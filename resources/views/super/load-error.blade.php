<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Page did not load</title>
<link rel="stylesheet" href="{{ asset('modules/super/moopos.css?v=gaps1') }}">
</head>
<body>
<div class="sa-panel sa-blank" role="alert">
    <h1>This page did not load</h1>
    <p>Reload it. If it fails again, check that the database is running.</p>
    <a class="sa-btn" href="{{ url()->current() }}">Reload page</a>
</div>
</body>
</html>
