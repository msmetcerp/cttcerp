<link rel="stylesheet" href="{{ asset('css/roster-assignment-picker.css') }}?v=2">

<script>
(function () {
    function bindRosterScrollBoxes(root) {
        (root || document).querySelectorAll('.sga-roster-checkbox-scroll').forEach(function (box) {
            if (box.dataset.sgaScrollBound === '1') {
                return;
            }

            box.dataset.sgaScrollBound = '1';

            box.addEventListener('wheel', function (event) {
                event.stopPropagation();
            }, { passive: true });
        });
    }

    function initRosterScrollBoxes() {
        bindRosterScrollBoxes(document);
    }
    
    document.addEventListener('DOMContentLoaded', initRosterScrollBoxes);
    document.addEventListener('livewire:navigated', initRosterScrollBoxes);
    document.addEventListener('livewire:init', function () {
        Livewire.hook('morph.updated', function () {
            initRosterScrollBoxes();
        });
    });
})();
</script>
