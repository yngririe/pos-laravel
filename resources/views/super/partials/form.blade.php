@php $fieldErrors = array_map(fn ($m) => \App\Support\ErrorHint::add($m[0]), $errors->messages()); @endphp
<script>
(function () {
    var serverErrors = @json($fieldErrors);
    function show(input, text) {
        var field = input.closest('.sa-field');
        if (!field) return;
        var note = field.querySelector('.sa-err') || field.appendChild(document.createElement('small'));
        note.className = 'sa-err';
        note.id = (input.id || input.name) + '-error';
        note.textContent = text;
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', note.id);
    }
    function fix(i) {
        var v = i.validity, label = i.labels[0] ? i.labels[0].firstChild.textContent.trim().toLowerCase() : 'this field';
        if (v.valueMissing) return (i.tagName === 'SELECT' || i.type === 'file' ? 'Choose ' : 'Enter ') + label + '.';
        if (v.typeMismatch) return 'Use a format like name@example.com.';
        if (v.tooShort) return 'Use at least ' + i.minLength + ' characters.';
        if (v.rangeUnderflow) return 'Enter ' + i.min + ' or more.';
        return i.validationMessage;
    }
    document.querySelectorAll('.sa-form input:not([type="password"]):not([type="hidden"]):not([required]):not([readonly])').forEach(function (i) {
        if (i.labels[0] && !/optional/i.test(i.labels[0].textContent)) i.labels[0].insertAdjacentHTML('beforeend', ' <span class="sa-opt">(optional)</span>');
    });
    Object.keys(serverErrors).forEach(function (name) {
        var i = document.querySelector('.sa-form [name="' + name + '"]');
        if (i) show(i, serverErrors[name]);
    });
    var first = null;
    document.addEventListener('invalid', function (e) {
        e.preventDefault();
        show(e.target, fix(e.target));
        if (!first) { first = e.target; setTimeout(function () { first.focus(); first = null; }); }
    }, true);
    document.addEventListener('input', function (e) {
        var note = e.target.closest('.sa-field') && e.target.closest('.sa-field').querySelector('.sa-err');
        if (note) { note.remove(); e.target.removeAttribute('aria-invalid'); }
    });
    document.querySelectorAll('.sa-form input[type="file"]').forEach(function (input) {
        var img = document.createElement('img');
        img.className = 'sa-preview'; img.alt = 'Selected photo'; img.hidden = true;
        input.after(img);
        input.addEventListener('change', function () {
            img.hidden = !input.files[0];
            if (input.files[0]) img.src = URL.createObjectURL(input.files[0]);
        });
    });
})();
</script>
