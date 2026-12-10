<dialog id="dm-confirm-dialog" class="dm-dialog" aria-labelledby="dm-confirm-title" aria-describedby="dm-confirm-body">
    <div class="p-6">
        <div class="flex items-start gap-3.5">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-sambal-border bg-sambal-soft text-sambal" aria-hidden="true">
                <x-icon name="alert-triangle" class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="dm-confirm-title" data-confirm-title class="font-display text-lg font-bold text-tinta">
                    Konfirmasi Tindakan
                </h2>
                <p id="dm-confirm-body" data-confirm-body class="mt-1.5 text-sm leading-relaxed text-lumut">
                    Apakah Anda yakin ingin melanjutkan tindakan ini?
                </p>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap justify-end gap-2.5">
            <button type="button" data-confirm-cancel class="dm-btn dm-btn-secondary dm-btn-sm">
                Batal
            </button>
            <button type="button" data-confirm-accept class="dm-btn dm-btn-primary dm-btn-sm">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</dialog>
