jQuery(document).ready(function ($) {
    function syncOrderContext() {
        if (typeof window.digagesApplyOrderContext === "function") {
            window.digagesApplyOrderContext();
        }
    }

    function populateSelect(id, data) {
        const $select = $(id);
        const records = Array.isArray(data) ? data : [];
        $select.empty();
        records.forEach((record) => {
            $select.append(new Option(record.name, record.id));
        });
    }

    function populateRecords(id, data) {
        const $container = $(id);
        const records = Array.isArray(data) ? data : [];
        $container.empty();
        if (records.length > 0) {
            const firstRecord = records[0];
            $container.html(firstRecord.details || '');
            syncOrderContext();
        }
    }
