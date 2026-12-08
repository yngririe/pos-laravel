<?php

namespace App\Support;

use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-branch store hours and printer settings (Phase 3).
 *
 * Both live as JSON on the branch row: branches.hours and branches.printer.
 *
 * HOURS: one entry per weekday, e.g. "mon" => ['open' => '15:00', 'close' => '02:00', 'closed' => false].
 * A close time earlier than the open time means the branch closes after midnight (3 PM to 2 AM).
 *
 * BUSINESS DAY: the day starts at the branch's earliest opening time across its open days
 * (default 15:00, the old fixed value). One start time per branch keeps every report bucket the same
 * for the whole week. Hours are validated so a past-midnight closing never goes later than that start.
 */
class BranchSettings
{
    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
    public const DAY_LABELS = [
        'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday',
        'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday',
    ];

    public const DEFAULT_OPEN  = '15:00';
    public const DEFAULT_CLOSE = '02:00';

    /** Petty cash and expenses stay editable this long after closing (the old 2 AM close -> 5 AM). */
    public const GRACE_MINUTES = 180;

    /** Paper widths: printable characters per line and the logo width in dots. */
    public const PAPER = [
        58 => ['chars' => 32, 'logo' => 260],
        80 => ['chars' => 48, 'logo' => 400],
    ];

    private static array $schedCache = [];
    private static ?array $timelineMap = null;
    private static ?bool $ready = null;

    /** True once the branches table has the hours / printer columns. */
    public static function ready(): bool
    {
        return self::$ready ??= Branch::tableExists()
            && Schema::hasColumn('branches', 'hours')
            && Schema::hasColumn('branches', 'printer');
    }

    /** Drop request-level caches (after saving). */
    public static function forget(): void
    {
        self::$schedCache  = [];
        self::$timelineMap = null;
    }

    // ── Hours ──────────────────────────────────────────────────────────────
    public static function defaultHours(): array
    {
        $hours = [];
        foreach (self::DAYS as $day) {
            $hours[$day] = ['open' => self::DEFAULT_OPEN, 'close' => self::DEFAULT_CLOSE, 'closed' => false];
        }
        return $hours;
    }

    /** Fill gaps and drop bad values so callers can trust every day exists and times are H:i. */
    public static function normalizeHours($raw): array
    {
        $raw   = is_array($raw) ? $raw : [];
        $hours = self::defaultHours();

        foreach (self::DAYS as $day) {
            $row = $raw[$day] ?? null;
            if (!is_array($row)) {
                continue;
            }
            if (isset($row['open']) && self::validTime($row['open'])) {
                $hours[$day]['open'] = $row['open'];
            }
            if (isset($row['close']) && self::validTime($row['close'])) {
                $hours[$day]['close'] = $row['close'];
            }
            $hours[$day]['closed'] = !empty($row['closed']);
        }

        return $hours;
    }

    // ── Schedules (hours with an effective-from date) ──────────────────────
    /**
     * branches.hours holds a history of weekly schedules:
     *   {"schedules":[{"from":null,"hours":{...}},{"from":"2026-12-20","hours":{...}}]}
     * The first entry (from = null) has always applied. A later entry applies from its date, starting at
     * ITS OWN business-day start (date + earliest opening time). Each moment therefore belongs to exactly
     * one schedule, so past orders keep the day boundary they were taken under.
     * The older flat format {"mon":{...},...} is read as a single schedule.
     */
    public static function normalizeSchedules($raw): array
    {
        $list = [];
        if (is_array($raw) && isset($raw['schedules']) && is_array($raw['schedules'])) {
            $byFrom = [];
            foreach ($raw['schedules'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $from = $row['from'] ?? null;
                if ($from !== null && !self::validDate($from)) {
                    continue;
                }
                $byFrom[(string) $from] = ['from' => $from, 'hours' => self::normalizeHours($row['hours'] ?? null)];
            }
            ksort($byFrom, SORT_STRING); // '' (no date) sorts first, then dates oldest to newest
            $list = array_values($byFrom);
        } else {
            $list[] = ['from' => null, 'hours' => self::normalizeHours($raw)];
        }

        if (!$list) {
            $list[] = ['from' => null, 'hours' => self::defaultHours()];
        }
        $list[0]['from'] = null;

        return $list;
    }

    private static function validDate($value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            && Carbon::hasFormat($value, 'Y-m-d');
    }

    /** Every schedule of a branch, oldest first (defaults when nothing is saved). */
    public static function schedules(int $branchId): array
    {
        if (isset(self::$schedCache[$branchId])) {
            return self::$schedCache[$branchId];
        }

        $raw = null;
        if ($branchId > 0 && self::ready()) {
            $raw = json_decode((string) DB::table('branches')->where('id', $branchId)->value('hours'), true);
        }

        return self::$schedCache[$branchId] = self::normalizeSchedules($raw);
    }

    /** The moment (Manila time) a schedule takes over: its date plus its own business-day start. */
    public static function boundary(array $schedule): ?Carbon
    {
        if ($schedule['from'] === null) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $schedule['from'], Pos::TZ)->startOfDay()
            ->addMinutes(self::startMinutesFromHours($schedule['hours']));
    }

    /** Index of the schedule in force at a Manila-local moment. */
    public static function indexAt(array $schedules, Carbon $nowLocal): int
    {
        $index = 0;
        foreach ($schedules as $i => $schedule) {
            $b = self::boundary($schedule);
            if ($b !== null && $nowLocal->greaterThanOrEqualTo($b)) {
                $index = $i;
            }
        }

        return $index;
    }

    /** The schedule in force now (or at $nowLocal). */
    public static function current(int $branchId, ?Carbon $nowLocal = null): array
    {
        $schedules = self::schedules($branchId);
        $now       = $nowLocal ? $nowLocal->copy() : Carbon::now(Pos::TZ);

        return $schedules[self::indexAt($schedules, $now)];
    }

    /** The scheduled change that has not started yet, if any (at most one is kept). */
    public static function pending(int $branchId, ?Carbon $nowLocal = null): ?array
    {
        $schedules = self::schedules($branchId);
        $now       = $nowLocal ? $nowLocal->copy() : Carbon::now(Pos::TZ);
        $index     = self::indexAt($schedules, $now);

        return $schedules[$index + 1] ?? null;
    }

    /** A branch's weekly hours in force now (defaults when none are saved). */
    public static function hours(int $branchId, ?Carbon $nowLocal = null): array
    {
        return self::current($branchId, $nowLocal)['hours'];
    }

    public static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        return $h * 60 + $m;
    }

    private static function validTime($value): bool
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    /** Minutes after local midnight when the branch's business day starts. */
    public static function startMinutesFromHours(array $hours): int
    {
        $opens = [];
        foreach ($hours as $day) {
            if (empty($day['closed'])) {
                $opens[] = self::minutes($day['open']);
            }
        }

        return $opens ? min($opens) : self::minutes(self::DEFAULT_OPEN);
    }

    public static function dayStartMinutes(int $branchId): int
    {
        return self::startMinutesFromHours(self::hours($branchId));
    }

    /**
     * Problems with a weekly schedule, as field => message (empty = valid).
     * A past-midnight close must not run past the business-day start, or the late orders
     * would be counted in the next day.
     */
    public static function hoursErrors(array $hours): array
    {
        $errors = [];
        $open   = array_filter($hours, fn ($d) => empty($d['closed']));

        if (!$open) {
            return ['hours' => 'Keep at least one day open.'];
        }

        foreach ($open as $day => $row) {
            if ($row['open'] === $row['close']) {
                $errors["hours.$day"] = self::DAY_LABELS[$day] . ': opening and closing time cannot be the same.';
            }
        }

        $start = self::startMinutesFromHours($hours);
        foreach ($open as $day => $row) {
            $o = self::minutes($row['open']);
            $c = self::minutes($row['close']);
            if ($c < $o && $c > $start) {
                $errors["hours.$day"] = self::DAY_LABELS[$day] . ': closing after midnight must be no later than ' . self::label(sprintf('%02d:%02d', intdiv($start, 60), $start % 60)) . ', the earliest opening time of the week.';
            }
        }

        return $errors;
    }

    public static function label(string $time): string
    {
        return Carbon::createFromFormat('H:i', $time)->format('g:i A');
    }

    // ── Business day in SQL ────────────────────────────────────────────────
    /**
     * `INTERVAL n MINUTE` to subtract from a Manila-local timestamp ($localExpr) so the date flips at the
     * day start that was in force at that moment. With $branchCol (e.g. 'o.branch_id') every row uses its
     * own branch's schedule history, for queries that cover several branches. Without it the given
     * branch ($branchId) is used.
     */
    public static function shiftSql(?string $branchCol, ?int $branchId, string $localExpr): string
    {
        $default = self::minutes(self::DEFAULT_OPEN);

        if ($branchCol !== null) {
            $map = self::timelineMap();
            if (!$map) {
                return "INTERVAL {$default} MINUTE";
            }
            $cases = '';
            foreach ($map as $id => $timeline) {
                $cases .= ' WHEN ' . (int) $id . ' THEN ' . self::minutesExpr($timeline, $localExpr);
            }
            return "INTERVAL (CASE {$branchCol}{$cases} ELSE {$default} END) MINUTE";
        }

        if (!$branchId) {
            return "INTERVAL {$default} MINUTE";
        }

        return 'INTERVAL ' . self::minutesExpr(self::timeline($branchId), $localExpr) . ' MINUTE';
    }

    /** [[from-boundary or null, day-start minutes], ...] oldest first. */
    private static function timeline(int $branchId): array
    {
        $timeline = [];
        foreach (self::schedules($branchId) as $schedule) {
            $b = self::boundary($schedule);
            $timeline[] = [$b?->format('Y-m-d H:i:s'), self::startMinutesFromHours($schedule['hours'])];
        }

        return $timeline;
    }

    /** SQL integer expression: the day-start minutes in force at $localExpr. */
    private static function minutesExpr(array $timeline, string $localExpr): string
    {
        if (count($timeline) === 1) {
            return (string) (int) $timeline[0][1];
        }

        $sql = 'CASE';
        for ($i = count($timeline) - 1; $i >= 1; $i--) {
            $sql .= " WHEN {$localExpr} >= '{$timeline[$i][0]}' THEN " . (int) $timeline[$i][1];
        }

        return '(' . $sql . ' ELSE ' . (int) $timeline[0][1] . ' END)';
    }

    /** branch id => timeline, only for branches that differ from "one schedule starting at the default". */
    private static function timelineMap(): array
    {
        if (self::$timelineMap !== null) {
            return self::$timelineMap;
        }

        $map = [];
        if (self::ready()) {
            $default = self::minutes(self::DEFAULT_OPEN);
            foreach (DB::table('branches')->whereNotNull('hours')->get(['id', 'hours']) as $row) {
                $timeline = self::timeline((int) $row->id);
                if (count($timeline) > 1 || $timeline[0][1] !== $default) {
                    $map[(int) $row->id] = $timeline;
                }
            }
        }

        return self::$timelineMap = $map;
    }

    // ── Is the branch open now? ────────────────────────────────────────────
    /**
     * The business day "now" belongs to and whether the branch is inside its hours.
     * 'open' includes the grace period after closing, so the end-of-shift paperwork
     * (petty cash, expenses) keeps working. 'closes' is the end of that window, for messages.
     */
    public static function state(int $branchId, ?Carbon $nowLocal = null): array
    {
        $now   = $nowLocal ? $nowLocal->copy() : Carbon::now(Pos::TZ);
        $hours = self::hours($branchId, $now); // the schedule in force at this moment
        $start = self::startMinutesFromHours($hours);

        $day  = $now->copy()->subMinutes($start)->startOfDay();
        $key  = self::DAYS[$day->dayOfWeekIso - 1];
        $row  = $hours[$key];

        $state = ['open' => false, 'date' => $day->format('Y-m-d'), 'closed_today' => !empty($row['closed']), 'window' => '', 'opens' => '', 'ends' => '', 'ends_next_day' => false, 'ends_at' => null];
        if ($state['closed_today']) {
            return $state;
        }

        $opensAt  = $day->copy()->setTimeFromTimeString($row['open']);
        $closesAt = $day->copy()->setTimeFromTimeString($row['close']);
        if ($closesAt->lessThanOrEqualTo($opensAt)) {
            $closesAt->addDay();
        }
        $endsAt = $closesAt->copy()->addMinutes(self::GRACE_MINUTES);

        $state['open']   = $now->greaterThanOrEqualTo($opensAt) && $now->lessThanOrEqualTo($endsAt);
        $state['window']        = $opensAt->format('g:i A') . '–' . $endsAt->format('g:i A');
        $state['opens']         = $opensAt->format('g:i A');
        $state['ends']          = $endsAt->format('g:i A');
        $state['ends_next_day'] = $endsAt->format('Y-m-d') !== $day->format('Y-m-d');
        $state['ends_at']       = $endsAt->format('Y-m-d H:i:s'); // end of the shift plus the grace period

        return $state;
    }

    /** Sentence fragment for "can only be changed ..." messages. */
    public static function stateMessage(array $state): string
    {
        return $state['closed_today']
            ? 'this branch is closed today (see Settings > Hours)'
            : 'during the active business hours (' . $state['window'] . ')';
    }

    /** The business-day start as text, e.g. "3:00 PM". */
    public static function startLabel(int $branchId): string
    {
        $m = self::dayStartMinutes($branchId);
        return self::label(sprintf('%02d:%02d', intdiv($m, 60), $m % 60));
    }

    /** Short text for the Settings header, e.g. "3:00 PM – 2:00 AM" or "Closed today". */
    public static function todayLabel(int $branchId): string
    {
        $now   = Carbon::now(Pos::TZ);
        $start = self::dayStartMinutes($branchId);
        $key   = self::DAYS[$now->copy()->subMinutes($start)->dayOfWeekIso - 1];
        $row   = self::hours($branchId)[$key];

        return !empty($row['closed']) ? 'Closed today' : self::label($row['open']) . ' – ' . self::label($row['close']);
    }

    // ── Changing the hours (effective-from) ────────────────────────────────
    /** Furthest ahead a change can be scheduled. */
    public const MAX_DAYS_AHEAD = 90;

    /**
     * Save a new weekly schedule. Returns field => message errors (empty = saved).
     *
     * - No $effectiveFrom: the schedule replaces the current one right away. Allowed only when the business
     *   day start does not change (closing times and closed days only), because then no past or live
     *   order can move to a different day.
     * - With $effectiveFrom (Y-m-d): the schedule starts on that date at its own day start. It must begin after
     *   the current shift (including the petty-cash grace) has ended, so today's sales, petty cash and
     *   expenses are never split. Earlier days keep the boundary they were recorded under.
     * Only one scheduled change is kept; a new one replaces it.
     */
    public static function applyHours(int $branchId, array $hours, ?string $effectiveFrom, ?Carbon $nowLocal = null): array
    {
        if (!self::ready()) {
            return ['hours' => 'Store hours cannot be saved yet. Run php artisan migrate first.'];
        }

        $now       = $nowLocal ? $nowLocal->copy() : Carbon::now(Pos::TZ);
        $schedules = self::schedules($branchId);
        $index     = self::indexAt($schedules, $now);
        $newStart  = self::startMinutesFromHours($hours);
        $oldStart  = self::startMinutesFromHours($schedules[$index]['hours']);

        if ($effectiveFrom === null || $effectiveFrom === '') {
            if ($newStart !== $oldStart) {
                return ['effective_from' => 'This changes the opening time (' . self::minutesLabel($oldStart) . ' to ' . self::minutesLabel($newStart) . '), so pick the date it should start. Past days keep their old start.'];
            }
            $schedules[$index]['hours'] = $hours;
            return self::persist($branchId, $schedules);
        }

        if (!self::validDate($effectiveFrom)) {
            return ['effective_from' => 'Pick a valid start date.'];
        }

        $state    = self::state($branchId, $now);
        $earliest = Carbon::createFromFormat('Y-m-d', $state['date'], Pos::TZ)->addDay()->startOfDay();
        $latest   = $now->copy()->startOfDay()->addDays(self::MAX_DAYS_AHEAD);
        $from     = Carbon::createFromFormat('Y-m-d', $effectiveFrom, Pos::TZ)->startOfDay();

        if ($from->lessThan($earliest) || $from->greaterThan($latest)) {
            return ['effective_from' => 'Pick a date from ' . $earliest->format('M j, Y') . ' to ' . $latest->format('M j, Y') . '.'];
        }

        $boundary = $from->copy()->addMinutes($newStart);
        $minStart = $now->copy();
        if (!empty($state['ends_at'])) {
            $minStart = Carbon::createFromFormat('Y-m-d H:i:s', $state['ends_at'], Pos::TZ);
            if ($minStart->lessThan($now)) {
                $minStart = $now->copy();
            }
        }
        if ($boundary->lessThanOrEqualTo($minStart)) {
            return ['effective_from' => 'The new day would start at ' . $boundary->format('M j, g:i A') . ', before the current shift ends (' . $minStart->format('M j, g:i A') . '). Pick a later date.'];
        }

        // Keep history up to and including the schedule in force now; replace any older scheduled change.
        $schedules   = array_slice($schedules, 0, $index + 1);
        $schedules[] = ['from' => $effectiveFrom, 'hours' => $hours];

        return self::persist($branchId, $schedules);
    }

    /** Drop the scheduled change that has not started yet. */
    public static function cancelPending(int $branchId, ?Carbon $nowLocal = null): bool
    {
        $now       = $nowLocal ? $nowLocal->copy() : Carbon::now(Pos::TZ);
        $schedules = self::schedules($branchId);
        $index     = self::indexAt($schedules, $now);
        if (!isset($schedules[$index + 1])) {
            return false;
        }

        return self::persist($branchId, array_slice($schedules, 0, $index + 1)) === [];
    }

    private static function persist(int $branchId, array $schedules): array
    {
        $ok = self::save($branchId, 'hours', ['schedules' => array_values($schedules)]);

        return $ok ? [] : ['hours' => 'Store hours cannot be saved yet. Run php artisan migrate first.'];
    }

    private static function minutesLabel(int $minutes): string
    {
        return self::label(sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60));
    }

    // ── Printer ────────────────────────────────────────────────────────────
    public static function defaultPrinter(): array
    {
        return ['paper_width' => 58, 'auto_print' => true, 'copies' => 1];
    }

    public static function normalizePrinter($raw): array
    {
        $raw     = is_array($raw) ? $raw : [];
        $printer = self::defaultPrinter();

        if (isset($raw['paper_width']) && isset(self::PAPER[(int) $raw['paper_width']])) {
            $printer['paper_width'] = (int) $raw['paper_width'];
        }
        if (array_key_exists('auto_print', $raw)) {
            $printer['auto_print'] = (bool) $raw['auto_print'];
        }
        if (isset($raw['copies'])) {
            $printer['copies'] = max(1, min(3, (int) $raw['copies']));
        }

        return $printer;
    }

    public static function printer(int $branchId): array
    {
        $raw = null;
        if ($branchId > 0 && self::ready()) {
            $raw = json_decode((string) DB::table('branches')->where('id', $branchId)->value('printer'), true);
        }

        return self::normalizePrinter($raw);
    }

    // ── Saving ─────────────────────────────────────────────────────────────
    /** Write one JSON column on the branch's row, creating the row first if a legacy branch has none. */
    public static function save(int $branchId, string $column, array $value): bool
    {
        if (!self::ready() || !in_array($column, ['hours', 'printer'], true)) {
            return false;
        }

        $json = json_encode($value);
        $done = DB::table('branches')->where('id', $branchId)->update([$column => $json, 'updated_at' => now()]);

        if (!$done && !DB::table('branches')->where('id', $branchId)->exists()) {
            Branch::ensureFor($branchId, Pos::branchName());
            DB::table('branches')->where('id', $branchId)->update([$column => $json, 'updated_at' => now()]);
        }

        self::forget();
        return true;
    }
}
