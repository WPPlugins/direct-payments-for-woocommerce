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
            const firstRecord = data[0];
            $container.html(firstRecord.details);
            syncOrderContext();
        }
    }
