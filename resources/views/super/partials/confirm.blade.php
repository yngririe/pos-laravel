<dialog class="sa-confirm" aria-labelledby="sa-confirm-text">
    <p id="sa-confirm-text"></p>
    <form method="dialog"><button class="sa-btn sa-btn--ghost" value="no">Keep as is</button><button class="sa-btn" value="yes"></button></form>
</dialog>
<script>
(function () {
    var box = document.querySelector('.sa-confirm'), pending;
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.dataset.confirm || f.dataset.ok) return;
        e.preventDefault();
        pending = [f, e.submitter];
        box.querySelector('p').textContent = f.dataset.confirm;
        box.querySelector('[value="yes"]').textContent = e.submitter ? e.submitter.textContent.trim() : 'Continue';
        box.returnValue = '';
        box.showModal();
    }, true);
    box.addEventListener('close', function () {
        if (box.returnValue !== 'yes' || !pending) return;
        pending[0].dataset.ok = '1';
        pending[0].requestSubmit(pending[1]);
        delete pending[0].dataset.ok;
    });
})();
</script>
