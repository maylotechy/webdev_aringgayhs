document.addEventListener('DOMContentLoaded', function() {

    const showAlert = (formId, message, type) => {
        const form = document.getElementById(formId);
        if (!form) {
            // Try to find a non-form alert container (e.g., admin-alert-msg)
            const alertDiv = document.getElementById(formId);
            if (alertDiv) {
                alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
                alertDiv.innerHTML = `${message} <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
                alertDiv.style.display = 'block';
            }
            return;
        }

        const msgDiv = form.querySelector('#alert-msg, .alert-msg');
        if (msgDiv) {
            msgDiv.className = `alert alert-${type} mb-3`;
            msgDiv.textContent = message;
            msgDiv.style.display = 'block';
        }
    };

    const submitAuthForm = (formId, endpoint, action) => {
        const form = document.getElementById(formId);
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const btnText = submitBtn.textContent;

                const formData = new FormData(this);
                formData.append('action', action);
                const data = Object.fromEntries(formData);

                submitBtn.disabled = true;
                submitBtn.textContent = 'Loading...';

                const msgDiv = form.querySelector('#alert-msg, .alert-msg');
                if (msgDiv) msgDiv.style.display = 'none';

                fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                })
                    .then(res => res.json())
                    .then(json => {
                        if (json.success) {
                            showAlert(formId, json.message, 'success');

                            if (json.redirect) {
                                setTimeout(() => window.location.href = json.redirect, 1500);
                            } else if (json.reload) {
                                setTimeout(() => window.location.reload(), 1000);
                            } else {
                                submitBtn.disabled = false;
                                submitBtn.textContent = btnText;
                            }
                        } else {
                            showAlert(formId, json.message, 'danger');
                            submitBtn.disabled = false;
                            submitBtn.textContent = btnText;
                        }
                    })
                    .catch(err => {
                        console.error('Fetch Error:', err);
                        showAlert(formId, 'A network error occurred. Please try again.', 'danger');
                        submitBtn.disabled = false;
                        submitBtn.textContent = btnText;
                    });
            });
        }
    };

    submitAuthForm('register-form', '/enrollment_system/ajax/auth.php', 'register');
    submitAuthForm('login-form', '/enrollment_system/ajax/auth.php', 'login');
    submitAuthForm('verify-form', '/enrollment_system/ajax/verify.php', 'verify');
    submitAuthForm('resend-form', '/enrollment_system/ajax/verify.php', 'resend');

    const enrollForm = document.getElementById('enrollment-form');
    if (enrollForm) {
        enrollForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const msgDiv = document.getElementById('enroll-alert-msg');
            const submitBtn = enrollForm.querySelector('button[type="submit"]');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';

            fetch('/enrollment_system/ajax/student_enroll.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        msgDiv.className = 'alert alert-success';
                        msgDiv.textContent = data.message;
                        setTimeout(() => window.location.href = '/enrollment_system/student/transaction.php', 2000);
                    } else {
                        msgDiv.className = 'alert alert-danger';
                        msgDiv.textContent = data.message;
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Submit Application';
                    }
                })
                .catch(err => {
                    console.error('Fetch Error:', err);
                    msgDiv.className = 'alert alert-danger';
                    msgDiv.textContent = 'A network error occurred. Please try again.';
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Application';
                });
        });
    }

    // --- Teacher Dashboard Logic ---
    const teacherMainContent = document.querySelector('.main-content');
    const detailsModalElement = document.getElementById('detailsModal');
    const approveModalElement = document.getElementById('approveModal');
    const rejectModalElement = document.getElementById('rejectModal');

    if (teacherMainContent && detailsModalElement && approveModalElement && rejectModalElement) {

        const detailsModal = new bootstrap.Modal(detailsModalElement);

        detailsModalElement.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const appId = button.dataset.id;

            const modalSpinner = document.getElementById('modal-loading-spinner');
            const modalContent = document.getElementById('modal-details-content');
            const modalAlert = document.getElementById('modal-alert-msg');

            modalSpinner.style.display = 'block';
            modalContent.style.display = 'none';
            modalAlert.style.display = 'none';

            const formData = new FormData();
            formData.append('action', 'view');
            formData.append('app_id', appId);

            fetch('/enrollment_system/ajax/teacher_actions.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(response => {
                    modalSpinner.style.display = 'none';
                    if (response.success) {
                        modalContent.style.display = 'block';
                        const data = response.data;

                        document.getElementById('modal-student-name').textContent = `${data.first_name} ${data.last_name}`;
                        document.getElementById('modal-email').textContent = data.email || 'N/A';
                        document.getElementById('modal-lrn').textContent = data.lrn || 'N/A';
                        document.getElementById('modal-age').textContent = data.age || 'N/A';
                        document.getElementById('modal-gender').textContent = data.gender || 'N/A';
                        document.getElementById('modal-address').textContent = data.address || 'N/A';
                        document.getElementById('modal-last-school').textContent = data.last_school_attended || 'N/A';
                        document.getElementById('modal-last-school-year').textContent = data.last_school_year || 'N/A';
                        document.getElementById('modal-honors').textContent = data.honors || 'N/A';
                        document.getElementById('modal-mother-name').textContent = data.mother_name || 'N/A';
                        document.getElementById('modal-mother-occ').textContent = data.mother_occupation || 'N/A';
                        document.getElementById('modal-father-name').textContent = data.father_name || 'N/A';
                        document.getElementById('modal-father-occ').textContent = data.father_occupation || 'N/A';

                        const idPic = document.getElementById('modal-id-picture');
                        idPic.src = `/enrollment_system/${data.id_picture_path}`;
                        idPic.onerror = () => { idPic.src = 'https://placehold.co/300x300/e9ecef/6c757d?text=Image+Not+Found'; };

                    } else {
                        modalAlert.textContent = response.message;
                        modalAlert.style.display = 'block';
                    }
                })
                .catch(err => {
                    modalSpinner.style.display = 'none';
                    modalAlert.textContent = 'A network error occurred. Please try again.';
                    modalAlert.style.display = 'block';
                });
        });

        const approveModal = new bootstrap.Modal(approveModalElement);
        const approveStudentName = document.getElementById('approve-student-name');
        const confirmApproveBtn = document.getElementById('confirm-approve-btn');

        const rejectModal = new bootstrap.Modal(rejectModalElement);
        const rejectStudentName = document.getElementById('reject-student-name');
        const confirmRejectBtn = document.getElementById('confirm-reject-btn');

        approveModalElement.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const appId = button.dataset.id;
            const studentName = button.dataset.name;

            approveStudentName.textContent = studentName;
            confirmApproveBtn.dataset.id = appId;
        });

        rejectModalElement.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const appId = button.dataset.id;
            const studentName = button.dataset.name;

            rejectStudentName.textContent = studentName;
            confirmRejectBtn.dataset.id = appId;
        });

        confirmApproveBtn.addEventListener('click', function () {
            const appId = this.dataset.id;
            handleTeacherAction('approve', appId, approveModal, this);
        });

        confirmRejectBtn.addEventListener('click', function () {
            const appId = this.dataset.id;
            handleTeacherAction('reject', appId, rejectModal, this);
        });

        function handleTeacherAction(action, appId, modalInstance, button) {
            const row = document.getElementById('app-row-' + appId);
            const msgDiv = document.getElementById('teacher-alert-msg');
            msgDiv.style.display = 'none';

            const formData = new FormData();
            formData.append('action', action);
            formData.append('app_id', appId);

            const btnText = button.textContent;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';

            fetch('/enrollment_system/ajax/teacher_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    modalInstance.hide();
                    button.disabled = false;
                    button.textContent = btnText;

                    if (data.success) {
                        showAlert('teacher-alert-msg', data.message, 'success');

                        row.style.opacity = '0';
                        row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                        row.style.transform = 'translateX(50px)';
                        setTimeout(() => {
                            row.remove();
                            const tableBody = document.querySelector('.table tbody');
                            if (tableBody && tableBody.children.length === 0) {
                                window.location.reload();
                            }
                        }, 500);
                    } else {
                        showAlert('teacher-alert-msg', data.message, 'danger');
                    }
                })
                .catch(err => {
                    modalInstance.hide();
                    button.disabled = false;
                    button.textContent = btnText;
                    console.error('Fetch Error:', err);
                    showAlert('teacher-alert-msg', 'A network error occurred. Please try again.', 'danger');
                });
        }
    }

    // --- ADMIN: Add Teacher ---
    const addTeacherForm = document.getElementById('add-teacher-form');
    if (addTeacherForm) {
        const picInput = addTeacherForm.querySelector('input[name="profile_picture"]');
        const picPreview = addTeacherForm.querySelector('.profile-img-preview');
        if (picInput && picPreview) {
            picInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        picPreview.src = e.target.result;
                    }
                    reader.readAsDataURL(file);
                } else {
                    picPreview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                }
            });
        }

        addTeacherForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'add_teacher');

            const msgDiv = document.getElementById('admin-alert-msg');
            msgDiv.style.display = 'none';
            const submitBtn = this.querySelector('button[type="submit"]');
            const btnText = submitBtn.textContent;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding Teacher...';

            fetch('/enrollment_system/ajax/admin_actions.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = btnText;
                    if (data.success) {
                        showAlert('admin-alert-msg', data.message, 'success');
                        addTeacherForm.reset();
                        picPreview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        showAlert('admin-alert-msg', data.message, 'danger');
                    }
                })
                .catch(err => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = btnText;
                    console.error('Fetch Error:', err);
                    showAlert('admin-alert-msg', 'A network error occurred. Please try again.', 'danger');
                });
        });
    }

    // --- ADMIN: Edit Teacher ---
    const editTeacherModalElement = document.getElementById('editTeacherModal');
    if (editTeacherModalElement) {

        const editTeacherModal = new bootstrap.Modal(editTeacherModalElement);
        const editTeacherForm = document.getElementById('edit-teacher-form');
        const editTeacherPicInput = editTeacherForm.querySelector('input[name="profile_picture"]');
        const editTeacherPicPreview = editTeacherForm.querySelector('.profile-img-preview');

        if(editTeacherPicInput && editTeacherPicPreview) {
            editTeacherPicInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        editTeacherPicPreview.src = e.target.result;
                    }
                    reader.readAsDataURL(file);
                }
            });
        }

        editTeacherModalElement.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const userId = button.dataset.userId;

            const spinner = document.getElementById('edit-teacher-spinner');
            const content = document.getElementById('edit-teacher-content');
            const alert = document.getElementById('edit-teacher-alert-msg');

            spinner.style.display = 'block';
            content.style.display = 'none';
            alert.style.display = 'none';
            editTeacherForm.reset();

            const formData = new FormData();
            formData.append('action', 'get_teacher');
            formData.append('user_id', userId);

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(response => {
                    spinner.style.display = 'none';
                    if (response.success) {
                        content.style.display = 'block';
                        const data = response.data;
                        document.getElementById('edit-user-id').value = userId;
                        document.getElementById('edit-first-name').value = data.first_name;
                        document.getElementById('edit-last-name').value = data.last_name;
                        document.getElementById('edit-email').value = data.email;
                        document.getElementById('edit-assigned-grade-level').value = data.assigned_grade_level;

                        const preview = document.getElementById('edit-profile-img-preview');
                        if (data.profile_picture_path) {
                            preview.src = `/enrollment_system/${data.profile_picture_path}`;
                        } else {
                            preview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                        }
                    } else {
                        alert.textContent = response.message;
                        alert.style.display = 'block';
                    }
                });
        });

        editTeacherForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'update_teacher'); // Explicitly set action

            const msgDiv = document.getElementById('edit-teacher-alert-msg');
            const submitBtn = editTeacherForm.querySelector('button[type="submit"]');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
            msgDiv.style.display = 'none';

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        msgDiv.className = 'alert alert-success';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        msgDiv.className = 'alert alert-danger';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                    }
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Changes';
                });
        });
    }

    // --- ADMIN: Edit Student ---
    const editStudentModalElement = document.getElementById('editStudentModal');
    if (editStudentModalElement) {

        const editStudentModal = new bootstrap.Modal(editStudentModalElement);
        const editStudentForm = document.getElementById('edit-student-form');
        const editStudentPicInput = editStudentForm.querySelector('input[name="profile_picture"]');
        const editStudentPicPreview = editStudentForm.querySelector('.profile-img-preview');

        if(editStudentPicInput && editStudentPicPreview) {
            editStudentPicInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        editStudentPicPreview.src = e.target.result;
                    }
                    reader.readAsDataURL(file);
                }
            });
        }

        editStudentModalElement.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const userId = button.dataset.userId;

            const spinner = document.getElementById('edit-student-spinner');
            const content = document.getElementById('edit-student-content');
            const alert = document.getElementById('edit-student-alert-msg');

            spinner.style.display = 'block';
            content.style.display = 'none';
            alert.style.display = 'none';
            editStudentForm.reset();

            const formData = new FormData();
            formData.append('action', 'get_student');
            formData.append('user_id', userId);

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(response => {
                    spinner.style.display = 'none';
                    if (response.success) {
                        content.style.display = 'block';
                        const data = response.data;
                        document.getElementById('edit-student-user-id').value = userId;
                        document.getElementById('edit-student-first-name').value = data.first_name;
                        document.getElementById('edit-student-last-name').value = data.last_name;
                        document.getElementById('edit-student-email').value = data.email;
                        document.getElementById('edit-student-is-verified').value = data.is_verified;

                        const preview = document.getElementById('edit-student-profile-img-preview');
                        if (data.profile_picture_path) {
                            preview.src = `/enrollment_system/${data.profile_picture_path}`;
                        } else {
                            preview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                        }
                    } else {
                        alert.textContent = response.message;
                        alert.style.display = 'block';
                    }
                });
        });

        editStudentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'update_student'); // Explicitly set action

            const msgDiv = document.getElementById('edit-student-alert-msg');
            const submitBtn = editStudentForm.querySelector('button[type="submit"]');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
            msgDiv.style.display = 'none';

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        msgDiv.className = 'alert alert-success';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        msgDiv.className = 'alert alert-danger';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                    }
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Changes';
                });
        });
    }

    // --- ADMIN: Edit Application ---
    const editApplicationModalElement = document.getElementById('editApplicationModal');
    if (editApplicationModalElement) {
        const editApplicationModal = new bootstrap.Modal(editApplicationModalElement);
        const editApplicationForm = document.getElementById('edit-application-form');

        editApplicationModalElement.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const appId = button.dataset.appId; // FIX: Correctly reading data-app-id

            const spinner = document.getElementById('edit-application-spinner');
            const content = document.getElementById('edit-application-content');
            const alert = document.getElementById('edit-application-alert-msg');

            spinner.style.display = 'block';
            content.style.display = 'none';
            alert.style.display = 'none';
            editApplicationForm.reset();

            const formData = new FormData();
            formData.append('action', 'get_application');
            formData.append('app_id', appId);

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(response => {
                    spinner.style.display = 'none';
                    if (response.success) {
                        content.style.display = 'block';
                        const data = response.data;
                        document.getElementById('edit-app-id').value = appId;
                        document.getElementById('edit-app-student-name').textContent = `${data.student_name} (${data.student_email})`;
                        document.getElementById('edit-app-status').value = data.status;
                        document.getElementById('edit-app-lrn').value = data.lrn;
                        document.getElementById('edit-app-grade-level').value = data.grade_level_to_enroll;
                        document.getElementById('edit-app-age').value = data.age;
                        document.getElementById('edit-app-gender').value = data.gender;
                        document.getElementById('edit-app-address').value = data.address;
                        document.getElementById('edit-app-mother-name').value = data.mother_name;
                        document.getElementById('edit-app-father-name').value = data.father_name;
                        document.getElementById('edit-app-last-school').value = data.last_school_attended;
                        document.getElementById('edit-app-last-school-year').value = data.last_school_year;
                        document.getElementById('edit-app-honors').value = data.honors;

                    } else {
                        alert.textContent = response.message;
                        alert.style.display = 'block';
                    }
                });
        });

        editApplicationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'update_application'); // Explicitly set action

            const msgDiv = document.getElementById('edit-application-alert-msg');
            const submitBtn = editApplicationForm.querySelector('button[type="submit"]');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
            msgDiv.style.display = 'none';

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        msgDiv.className = 'alert alert-success';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        msgDiv.className = 'alert alert-danger';
                        msgDiv.textContent = data.message;
                        msgDiv.style.display = 'block';
                    }
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Changes';
                });
        });
    }

    // --- ADMIN: Delete User/Application Logic ---
    const deleteModalElement = document.getElementById('deleteUserModal');
    if (deleteModalElement) {
        const deleteModal = new bootstrap.Modal(deleteModalElement);
        const confirmDeleteBtn = document.getElementById('confirmDeleteButton');

        deleteModalElement.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const userName = button.dataset.userName;
            const userId = button.dataset.userId;
            const appId = button.dataset.appId;
            const role = button.dataset.userRole;

            document.getElementById('delete-item-name').textContent = userName;

            confirmDeleteBtn.dataset.userId = userId || '';
            confirmDeleteBtn.dataset.appId = appId || '';
            confirmDeleteBtn.dataset.role = role || '';
        });

        confirmDeleteBtn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            const appId = this.dataset.appId;
            const role = this.dataset.role;
            const msgDiv = document.getElementById('admin-alert-msg');

            const formData = new FormData();
            let rowId;

            if (role === 'teacher' || role === 'student') {
                formData.append('action', 'delete_user');
                formData.append('user_id', userId);
                rowId = `user-row-${userId}`;
            } else if (role === 'application') {
                formData.append('action', 'delete_application');
                formData.append('app_id', appId);
                rowId = `app-row-${appId}`;
            } else {
                return;
            }

            this.disabled = true;
            this.textContent = 'Deleting...';

            fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    deleteModal.hide();
                    if (data.success) {
                        showAlert('admin-alert-msg', data.message, 'success');
                        const row = document.getElementById(rowId);
                        if (row) {
                            row.style.opacity = '0.5';
                            row.style.transition = 'opacity 0.5s ease';
                            setTimeout(() => row.remove(), 500);
                        }
                    } else {
                        showAlert('admin-alert-msg', data.message, 'danger');
                    }
                    this.disabled = false;
                    this.textContent = 'Yes, Delete';
                });
        });
    }

});