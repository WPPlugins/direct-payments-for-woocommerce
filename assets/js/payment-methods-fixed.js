jQuery(document).ready(function ($) {
    function syncOrderContext() {
        if (typeof window.digagesApplyOrderContext === "function") {
            window.digagesApplyOrderContext();
        }
    }

    function populateSelect(id, data) {
        const $select = $(id);
        $select.empty();
        data.forEach((record) => {
            $select.append(new Option(record.name, record.id));
        });
    }

    function populateRecords(id, data) {
        const $container = $(id);
        $container.empty();
        if (data.length > 0) {
            $container.html(data[0].details);
            syncOrderContext();
        }
    }

    function showRecordDetails(selectId, containerId, data) {
        $(selectId).off("change.digages").on("change.digages", function () {
            const selectedId = $(this).val();
