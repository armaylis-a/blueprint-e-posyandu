(function syncImmunizationTargetAge() {
    var typeSelect = document.getElementById('id_jenis_imunisasi');
    var ageSelect = document.getElementById('usia_target');

    if (!typeSelect || !ageSelect) {
        return;
    }

    function selectAgeForType() {
        var selectedType = typeSelect.options[typeSelect.selectedIndex];
        var age = selectedType ? selectedType.getAttribute('data-age') : '';
        ageSelect.value = age || '';
    }

    function selectTypeForAge() {
        var selectedAge = ageSelect.options[ageSelect.selectedIndex];
        var typeId = selectedAge ? selectedAge.getAttribute('data-type-id') : '';
        if (typeId) {
            typeSelect.value = typeId;
        }
    }

    typeSelect.addEventListener('change', selectAgeForType);
    ageSelect.addEventListener('change', selectTypeForAge);
    selectAgeForType();
}());
