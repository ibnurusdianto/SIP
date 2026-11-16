<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="modalTambahKategoriLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h3 class="modal-title fs-5 fw-bold" id="modalTambahKategoriLabel">Tambah Kategori</h3>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form id="formTambahKategori" novalidate onsubmit="event.preventDefault();">
        <div class="modal-body">
          <div id="categoryModalAlert" class="alert alert-danger d-none" role="alert">
            <div class="d-flex align-items-start gap-2">
              <i class="bi bi-exclamation-circle-fill fs-5 flex-shrink-0 mt-1" aria-hidden="true"></i>
              <div class="flex-grow-1">
                <div id="categoryModalAlertMessage"></div>
                <div id="categoryModalExistingAction" class="mt-2 d-none">
                  <button type="button" id="btnGunakanKategoriExisting" class="btn btn-sm btn-outline-danger bg-white">
                    <i class="bi bi-check2-circle me-1"></i> Pilih kategori ini
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-1">
            <label for="category_modal_name" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
            <input
              type="text"
              id="category_modal_name"
              name="name"
              class="form-control"
              placeholder="Contoh: Fiksi Ilmiah, Komputer, Sejarah"
              maxlength="100"
              autocomplete="off"
              required
            />
            <div id="category_modal_feedback" class="invalid-feedback d-none"></div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnBatalKategori">Batal</button>
          <button type="button" class="btn btn-primary" id="btnSimpanKategori">
            <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerSimpanKategori" role="status" aria-hidden="true"></span>
            <span id="labelSimpanKategori">Simpan Kategori</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('modalTambahKategori');
  if (!modalEl) {
    return;
  }

  const formModal = document.getElementById('formTambahKategori');
  const inputName = document.getElementById('category_modal_name');
  const btnSubmit = document.getElementById('btnSimpanKategori');
  const btnCancel = document.getElementById('btnBatalKategori');
  const spinner = document.getElementById('spinnerSimpanKategori');
  const labelSimpan = document.getElementById('labelSimpanKategori');
  const alertBox = document.getElementById('categoryModalAlert');
  const alertMessage = document.getElementById('categoryModalAlertMessage');
  const existingAction = document.getElementById('categoryModalExistingAction');
  const btnUseExisting = document.getElementById('btnGunakanKategoriExisting');
  const categorySelect = document.getElementById('category_id');
  const btnOpenModal = document.getElementById('btnBukaModalKategori');
  const toastBox = document.getElementById('categorySuccessToast');
  const toastMessage = document.getElementById('categorySuccessToastMessage');

  let currentExistingCategory = null;
  let isSubmitting = false;

  function clearModalErrors() {
    alertBox.classList.add('d-none');
    alertMessage.textContent = '';
    existingAction.classList.add('d-none');
    currentExistingCategory = null;
    inputName.classList.remove('is-invalid');
  }

  function showCategorySuccess(message) {
    if (toastBox && toastMessage) {
      toastMessage.textContent = message;
      toastBox.classList.remove('d-none');
      toastBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      setTimeout(function () {
        toastBox.classList.add('d-none');
      }, 5000);
    }
  }

  function selectCategoryInDropdown(category) {
    if (!categorySelect) {
      return;
    }

    const emptyOption = categorySelect.querySelector('option[value=""]');
    if (emptyOption && emptyOption.textContent.includes('Belum ada kategori')) {
      emptyOption.textContent = 'Pilih Kategori';
    }

    let option = categorySelect.querySelector('option[value="' + category.id + '"]');
    if (!option) {
      option = new Option(category.name, category.id, true, true);
      categorySelect.appendChild(option);
    }
    categorySelect.value = String(category.id);
    categorySelect.classList.remove('is-invalid');
  }

  modalEl.addEventListener('shown.bs.modal', function () {
    clearModalErrors();
    inputName.focus();
    inputName.select();
  });

  modalEl.addEventListener('hidden.bs.modal', function () {
    clearModalErrors();
    inputName.value = '';
    if (btnOpenModal) {
      btnOpenModal.focus();
    } else if (categorySelect) {
      categorySelect.focus();
    }
  });

  formModal.addEventListener('submit', function (e) {
    e.preventDefault();
    submitCategory();
  });

  inputName.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      submitCategory();
    }
  });

  btnSubmit.addEventListener('click', function () {
    submitCategory();
  });

  if (btnUseExisting) {
    btnUseExisting.addEventListener('click', function () {
      if (currentExistingCategory) {
        selectCategoryInDropdown(currentExistingCategory);
        showCategorySuccess('Kategori "' + currentExistingCategory.name + '" berhasil dipilih.');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
          modalInstance.hide();
        }
      }
    });
  }

  function submitCategory() {
    if (isSubmitting) {
      return;
    }

    const trimmedName = inputName.value.trim();
    if (!trimmedName) {
      alertMessage.textContent = 'Nama kategori wajib diisi.';
      existingAction.classList.add('d-none');
      alertBox.classList.remove('d-none');
      inputName.classList.add('is-invalid');
      inputName.focus();
      return;
    }

    if (trimmedName.length > 100) {
      alertMessage.textContent = 'Nama kategori maksimal 100 karakter.';
      existingAction.classList.add('d-none');
      alertBox.classList.remove('d-none');
      inputName.classList.add('is-invalid');
      inputName.focus();
      return;
    }

    clearModalErrors();
    isSubmitting = true;
    btnSubmit.disabled = true;
    btnCancel.disabled = true;
    spinner.classList.remove('d-none');
    labelSimpan.textContent = 'Menyimpan...';

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      || document.querySelector('input[name="_token"]')?.value
      || '';

    fetch('{{ route('admin.kategori.store') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify({ name: trimmedName }),
    })
      .then(async function (response) {
        const payload = await response.json().catch(function () {
          return {};
        });
        if (!response.ok) {
          throw { status: response.status, data: payload };
        }
        return payload;
      })
      .then(function (result) {
        const category = result.data;
        selectCategoryInDropdown(category);

        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
          modalInstance.hide();
        }

        showCategorySuccess(result.message || 'Kategori berhasil ditambahkan.');
        if (categorySelect) {
          categorySelect.focus();
        }
      })
      .catch(function (error) {
        let message = 'Terjadi kesalahan pada server saat menyimpan kategori.';
        currentExistingCategory = null;

        if (error.status === 422) {
          if (error.data && error.data.errors && error.data.errors.name && error.data.errors.name.length > 0) {
            message = error.data.errors.name[0];
          } else if (error.data && error.data.message) {
            message = error.data.message;
          }
          if (error.data && error.data.existing_category) {
            currentExistingCategory = error.data.existing_category;
          }
        } else if (error.status === 401) {
          message = 'Sesi Anda telah berakhir. Silakan login kembali.';
        } else if (error.status === 403) {
          message = error.data?.message || 'Anda tidak memiliki izin untuk menambah kategori.';
        } else if (error.status >= 500) {
          message = error.data?.message || 'Terjadi kesalahan pada server. Silakan coba sesaat lagi.';
        } else if (!navigator.onLine) {
          message = 'Koneksi internet terputus. Periksa jaringan Anda dan coba lagi.';
        }

        alertMessage.textContent = message;
        if (currentExistingCategory) {
          existingAction.classList.remove('d-none');
        } else {
          existingAction.classList.add('d-none');
        }
        alertBox.classList.remove('d-none');
        inputName.classList.add('is-invalid');
      })
      .finally(function () {
        isSubmitting = false;
        btnSubmit.disabled = false;
        btnCancel.disabled = false;
        spinner.classList.add('d-none');
        labelSimpan.textContent = 'Simpan Kategori';
      });
  }
});
</script>
@endpush
