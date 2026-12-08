// Add account: an owner picks a business, an admin or cashier picks a branch.
(function () {
    var role = document.getElementById('role');
    if (!role || role.tagName !== 'SELECT') return;

    var branchField = document.getElementById('branch-field');
    var businessField = document.getElementById('business-field');

    function toggle(box, show) {
        if (!box) return;
        box.hidden = !show;
        box.querySelectorAll('select').forEach(function (select) {
            select.disabled = !show;   // a disabled field is not submitted
            select.required = show;
        });
    }

    function sync() {
        var owner = role.value === 'owner';
        toggle(branchField, !owner);
        toggle(businessField, owner);
    }

    role.addEventListener('change', sync);
    sync();
})();
