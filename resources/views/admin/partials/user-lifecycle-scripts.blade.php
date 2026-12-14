<script>
    window.UserLifecycleUI = window.UserLifecycleUI || (function () {
        function getCsrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
        }

        function getSelectedIds(rowSelector = '.row-checkbox') {
            return Array.from(document.querySelectorAll(rowSelector + ':checked'))
                .map(cb => parseInt(cb.value, 10))
                .filter(id => !Number.isNaN(id));
        }

        function submitFallbackForm(url, method, payload = {}) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;

            const addField = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = String(value);
                form.appendChild(input);
            };

            addField('_token', getCsrfToken());
            if (method && method.toUpperCase() !== 'POST') {
                addField('_method', method.toUpperCase());
            }

            Object.entries(payload).forEach(([key, value]) => {
                if (Array.isArray(value)) {
                    value.forEach(item => addField(key + '[]', item));
                } else if (value !== undefined && value !== null) {
                    addField(key, typeof value === 'boolean' ? (value ? '1' : '0') : value);
                }
            });

            document.body.appendChild(form);
            form.submit();
        }

        async function sendJsonRequest(url, method, payload = {}) {
            const response = await fetch(url, {
                method: method.toUpperCase(),
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const err = new Error(data.message || 'Request failed. Please try again.');
                err.isServerError = true;
                throw err;
            }
            return data;
        }

        function executeWithFeedback({ url, method, payload, loadingTitle, successTitle, fallbackMessage }) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: loadingTitle || 'Processing...',
                    text: 'Please wait...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                sendJsonRequest(url, method, payload)
                    .then(data => {
                        Swal.fire({
                            icon: 'success',
                            title: successTitle || 'Done!',
                            text: data.message || fallbackMessage,
                            timer: 1400,
                            showConfirmButton: false
                        }).then(() => window.location.reload());
                    })
                    .catch(error => {
                        if (error && error.isServerError) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Action Failed',
                                text: error.message
                            });
                        } else {
                            submitFallbackForm(url, method, payload);
                        }
                    });
            } else {
                submitFallbackForm(url, method, payload);
            }
        }

        function initCheckboxes(selectAllId = 'selectAllCheckbox', rowSelector = '.row-checkbox') {
            const selectAll = document.getElementById(selectAllId);
            const rowCheckboxes = document.querySelectorAll(rowSelector);

            function syncSelectAllState() {
                if (!selectAll) return;
                const total = rowCheckboxes.length;
                const checkedCount = Array.from(rowCheckboxes).filter(cb => cb.checked).length;
                selectAll.checked = total > 0 && checkedCount === total;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < total;
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
                    selectAll.indeterminate = false;
                });
            }

            rowCheckboxes.forEach(cb => cb.addEventListener('change', syncSelectAllState));
        }

        function confirmToggleStatus(url, name, isCurrentlyActive) {
            const actionWord = isCurrentlyActive ? 'Deactivate' : 'Activate';
            const detailText = isCurrentlyActive
                ? 'This user will no longer be able to sign in until reactivated.'
                : 'This user will regain access to sign in.';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `${actionWord} Account?`,
                    html: `Are you sure you want to ${escapeHtml(actionWord.toLowerCase())} <strong>${escapeHtml(name)}</strong>?<br><small>${escapeHtml(detailText)}</small>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: isCurrentlyActive ? '#F3A521' : '#1EB564',
                    cancelButtonColor: '#7A8499',
                    confirmButtonText: `Yes, ${actionWord}`,
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: `btn ${isCurrentlyActive ? 'btn-warning text-white' : 'btn-success'} font-weight-bold px-2 py-1`,
                        cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                    },
                    buttonsStyling: false
                }).then(result => {
                    if (!result.isConfirmed) return;
                    executeWithFeedback({
                        url,
                        method: 'PATCH',
                        payload: {},
                        loadingTitle: `${isCurrentlyActive ? 'Deactivating' : 'Activating'}...`,
                        successTitle: isCurrentlyActive ? 'Deactivated!' : 'Activated!',
                        fallbackMessage: 'Status updated successfully.'
                    });
                });
            } else if (confirm(`${actionWord} ${name}? ${detailText}`)) {
                submitFallbackForm(url, 'PATCH');
            }
        }

        function confirmSoftDelete(url, entityLabel, itemName, extraNote) {
            const note = extraNote || `This ${entityLabel.toLowerCase()} will be soft-deleted and can be restored later.`;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `Soft Delete ${entityLabel}?`,
                    html: `Are you sure you want to soft delete <strong>${escapeHtml(itemName)}</strong>?<br><small>${escapeHtml(note)}</small>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#FA2833',
                    cancelButtonColor: '#7A8499',
                    confirmButtonText: `<i class="feather icon-trash-2 mr-50"></i> Yes, soft delete`,
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn btn-danger font-weight-bold px-2 py-1',
                        cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                    },
                    buttonsStyling: false
                }).then(result => {
                    if (!result.isConfirmed) return;
                    executeWithFeedback({
                        url,
                        method: 'DELETE',
                        payload: {},
                        loadingTitle: 'Soft Deleting...',
                        successTitle: 'Soft Deleted!',
                        fallbackMessage: `${entityLabel} soft-deleted successfully.`
                    });
                });
            } else if (confirm(`Soft delete ${itemName}?`)) {
                submitFallbackForm(url, 'DELETE');
            }
        }

        function confirmRestore(url, entityLabel, itemName) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `Restore ${entityLabel}?`,
                    html: `Restore <strong>${escapeHtml(itemName)}</strong> back to the active directory?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#1EB564',
                    cancelButtonColor: '#7A8499',
                    confirmButtonText: '<i class="feather icon-rotate-ccw mr-50"></i> Yes, restore',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn btn-success font-weight-bold px-2 py-1',
                        cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                    },
                    buttonsStyling: false
                }).then(result => {
                    if (!result.isConfirmed) return;
                    executeWithFeedback({
                        url,
                        method: 'PATCH',
                        payload: {},
                        loadingTitle: 'Restoring...',
                        successTitle: 'Restored!',
                        fallbackMessage: `${entityLabel} restored successfully.`
                    });
                });
            } else if (confirm(`Restore ${itemName}?`)) {
                submitFallbackForm(url, 'PATCH');
            }
        }

        function confirmBulkAction({
            url,
            method,
            nounSingular,
            nounPlural,
            actionTitle,
            confirmText,
            confirmBtnClass = 'btn-primary',
            icon = 'warning',
            detailText,
            extraPayload = {},
            rowSelector = '.row-checkbox'
        }) {
            const selectedIds = getSelectedIds(rowSelector);

            if (selectedIds.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: `No ${nounPlural} selected`,
                        text: `Please select at least one ${nounSingular} first.`,
                        confirmButtonColor: '#2477F9'
                    });
                } else {
                    alert(`Please select at least one ${nounSingular} first.`);
                }
                return;
            }

            const count = selectedIds.length;
            const noun = count === 1 ? nounSingular : nounPlural;
            const payload = Object.assign({ ids: selectedIds }, extraPayload);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: actionTitle,
                    html: `Apply this action to <strong>${escapeHtml(count)}</strong> selected ${escapeHtml(noun)}?<br><small>${escapeHtml(detailText)}</small>`,
                    icon,
                    showCancelButton: true,
                    cancelButtonColor: '#7A8499',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: `btn ${confirmBtnClass} font-weight-bold px-2 py-1`,
                        cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                    },
                    buttonsStyling: false
                }).then(result => {
                    if (!result.isConfirmed) return;
                    executeWithFeedback({
                        url,
                        method,
                        payload,
                        loadingTitle: 'Updating...',
                        successTitle: 'Completed!',
                        fallbackMessage: 'Bulk action completed successfully.'
                    });
                });
            } else if (confirm(`${actionTitle} (${count} ${noun})?`)) {
                submitFallbackForm(url, method, payload);
            }
        }

        return {
            initCheckboxes,
            getSelectedIds,
            confirmToggleStatus,
            confirmSoftDelete,
            confirmRestore,
            confirmBulkAction
        };
    })();
</script>
