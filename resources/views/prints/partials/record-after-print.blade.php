<script>
(function () {
    const saleId = {{ (int) $saleId }};
    const documentType = @json($documentType);
    const endpoint = @json(route('sales.record_print', $saleId));
    const csrfToken = @json(csrf_token());

    function runPrint() {
        return new Promise(function (resolve, reject) {
            let settled = false;

            function onAfterPrint() {
                if (settled) return;
                settled = true;
                window.removeEventListener('afterprint', onAfterPrint);
                resolve();
            }

            window.addEventListener('afterprint', onAfterPrint);

            try {
                if (typeof window.printContentSized === 'function') {
                    window.printContentSized();
                } else {
                    window.print();
                }
            } catch (error) {
                settled = true;
                window.removeEventListener('afterprint', onAfterPrint);
                reject(error);
            }
        });
    }

    function recordPrint() {
        return fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ document_type: documentType }),
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Gagal mencatat cetakan: ' + response.status);
            }
            return response.json();
        });
    }

    window.addEventListener('load', function () {
        setTimeout(function () {
            runPrint()
                .then(recordPrint)
                .catch(function (error) {
                    console.error('Jml Print tidak diperbarui:', error);
                });
        }, 400);
    });
})();
</script>
