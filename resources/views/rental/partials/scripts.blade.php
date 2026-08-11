<script>

    document.addEventListener('DOMContentLoaded', function () {

        initializeCurrency();
        initializeRental();
        initializeTenant();
        initializePayment();

    });


    // ======================================================================
    // Currency
    // ======================================================================

    function initializeCurrency() {

        const price = document.getElementById('price');
        const deposit = document.getElementById('deposit');
        const paidAmount = document.getElementById('paid_amount');

        function formatRupiah(e) {

            let value = e.target.value.replace(/\D/g, '');

            e.target.value = value
                ? Number(value).toLocaleString('id-ID')
                : '';

        }

        if (price)
            price.addEventListener('input', formatRupiah);

        if (deposit)
            deposit.addEventListener('input', formatRupiah);

        if (paidAmount)
            paidAmount.addEventListener('input', formatRupiah);

    }


    // ======================================================================
    // Rental
    // ======================================================================

    function initializeRental() {

        const billing = document.getElementById('billing_cycle');
        const start = document.getElementById('start_date');
        const end = document.getElementById('end_date');

        if (!billing || !start || !end)
            return;

        function calculateEndDate() {

            if (!start.value || !billing.value)
                return;

            let date = new Date(start.value);

            switch (billing.value) {

                case 'Weekly':
                    date.setDate(date.getDate() + 7);
                    break;

                case 'Monthly':
                    date.setMonth(date.getMonth() + 1);
                    break;

                case 'Yearly':
                    date.setFullYear(date.getFullYear() + 1);
                    break;

            }

            end.value = date.toISOString().split('T')[0];

        }

        billing.addEventListener('change', calculateEndDate);
        start.addEventListener('change', calculateEndDate);

    }


    // ======================================================================
    // Existing Tenant
    // ======================================================================

    function initializeTenant() {

        const checkbox = document.getElementById('use_existing_tenant');
        const wrapper = document.getElementById('existing-tenant-wrapper');
        const select = document.getElementById('existing_tenant');

        if (!checkbox || !wrapper || !select)
            return;

        function setReadonly(readonly) {

            const inputs = [
                'tenant_code',
                'name',
                'nik',
                'phone',
                'email',
                'npwp',
                'emergency_contact'
            ];

            inputs.forEach(name => {

                const input = document.querySelector(`[name="${name}"]`);

                if (input) {
                    input.readOnly = readonly;
                    input.classList.toggle('bg-gray-100', readonly);
                    input.classList.toggle('cursor-not-allowed', readonly);
                }

            });

            const textareas = [
                'address',
                'notes'
            ];

            textareas.forEach(name => {

                const textarea = document.querySelector(`[name="${name}"]`);

                if (textarea) {
                    textarea.readOnly = readonly;
                    textarea.classList.toggle('bg-gray-100', readonly);
                    textarea.classList.toggle('cursor-not-allowed', readonly);

                }

            });

        }
        const defaultTenantCode =
            document.querySelector('[name="tenant_code"]').value;

        function clearForm() {

            document.querySelector('[name="tenant_code"]').value = defaultTenantCode;
            document.querySelector('[name="name"]').value = '';
            document.querySelector('[name="nik"]').value = '';
            document.querySelector('[name="phone"]').value = '';
            document.querySelector('[name="email"]').value = '';
            document.querySelector('[name="npwp"]').value = '';
            document.querySelector('[name="address"]').value = '';
            document.querySelector('[name="emergency_contact"]').value = '';
            document.querySelector('[name="notes"]').value = '';

        }

        function toggle() {

            wrapper.classList.toggle('hidden', !checkbox.checked);

            if (!checkbox.checked) {

                select.value = "";

                clearForm();

                setReadonly(false);

            } else {

                setReadonly(true);

            }

        }

        checkbox.addEventListener('change', toggle);

        select.addEventListener('change', function () {

            const option = this.options[this.selectedIndex];

            if (!option.value)
                return;

            document.querySelector('[name="tenant_code"]').value = option.dataset.code;
            document.querySelector('[name="name"]').value = option.dataset.name;
            document.querySelector('[name="nik"]').value = option.dataset.nik;
            document.querySelector('[name="phone"]').value = option.dataset.phone;
            document.querySelector('[name="email"]').value = option.dataset.email;
            document.querySelector('[name="npwp"]').value = option.dataset.npwp;
            document.querySelector('[name="address"]').value = option.dataset.address;
            document.querySelector('[name="emergency_contact"]').value = option.dataset.emergency;
            document.querySelector('[name="notes"]').value = option.dataset.notes;

        });

        toggle();

    }


    // ======================================================================
    // Payment
    // ======================================================================

    function initializePayment() {

        const checkbox = document.getElementById('receive_payment');
        const form = document.getElementById('payment-form');
        const paymentProof = document.getElementById('payment_proof');
        const paymentPreview = document.getElementById('payment-file-preview');
        const paymentButton = document.getElementById('payment-file-button');

        if (!checkbox || !form)
            return;

        function toggle() {

            form.classList.toggle('hidden', !checkbox.checked);

        }

        checkbox.addEventListener('change', toggle);

        toggle();

        if (paymentProof && paymentPreview && paymentButton) {

            paymentProof.addEventListener('change', function () {

                if (this.files.length > 0) {

                    paymentPreview.innerHTML =
                        `📄 ${this.files[0].name}`;

                    paymentPreview.classList.remove(
                        'text-gray-500',
                        'bg-gray-50'
                    );

                    paymentPreview.classList.add(
                        'text-green-700',
                        'bg-green-50',
                        'border-green-300'
                    );

                    paymentButton.textContent = 'Change File';

                } else {

                    paymentPreview.innerHTML =
                        '📄 No file selected';

                    paymentPreview.classList.remove(
                        'text-green-700',
                        'bg-green-50',
                        'border-green-300'
                    );

                    paymentPreview.classList.add(
                        'text-gray-500',
                        'bg-gray-50'
                    );

                    paymentButton.textContent = 'Choose File';

                }

            });

        }

    }

</script>