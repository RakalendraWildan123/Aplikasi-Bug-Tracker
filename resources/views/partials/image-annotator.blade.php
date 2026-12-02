{{-- Modal & Helper Anotasi Gambar (Fabric.js) + Template Steps to Reproduce --}}
<div id="modal-image-annotator" class="hidden fixed inset-0 z-[70] bg-slate-950/75 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-3xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Anotasi Screenshot (Fabric.js)</h3>
                <p class="text-[11px] text-slate-500">Coret atau tambahkan kotak merah untuk menandai area bug/tugas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" id="btn-annotator-draw" class="px-2.5 py-1.5 rounded-lg border border-rose-300 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">
                    ✏️ Coretan Merah
                </button>
                <button type="button" id="btn-annotator-rect" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                    ⬜ Kotak Merah
                </button>
                <button type="button" id="btn-annotator-undo" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                    ↩️ Undo
                </button>
            </div>
        </div>

        <div class="p-4 bg-slate-100 overflow-auto flex items-center justify-center flex-1 min-h-[300px]">
            <canvas id="image-annotator-canvas" class="border border-slate-300 bg-white shadow-sm rounded"></canvas>
        </div>

        <div class="px-5 py-3.5 border-t border-slate-200 bg-white flex items-center justify-end gap-2">
            <button type="button" id="btn-annotator-cancel" class="px-4 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-annotator-save" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                Simpan Anotasi
            </button>
        </div>
    </div>
</div>

<script>
    window.insertBugReportTemplate = function (textareaId) {
        const el = document.getElementById(textareaId);
        if (!el) return;

        const template = [
            '1. Langkah Reproduksi:',
            '- ',
            '',
            '2. Hasil yang Diharapkan (Expected):',
            '- ',
            '',
            '3. Hasil Aktual (Actual):',
            '- ',
        ].join('\n');

        const current = (el.value || '').trim();
        if (current === '') {
            el.value = template;
        } else if (!current.includes('Langkah Reproduksi:')) {
            el.value = current + '\n\n' + template;
        }
        el.focus();
    };

    (function () {
        let fabricCanvas = null;
        let currentTargetInputId = null;
        let currentTargetPreviewId = null;
        let currentFileName = 'annotated-screenshot.png';

        const modal = document.getElementById('modal-image-annotator');
        const btnDraw = document.getElementById('btn-annotator-draw');
        const btnRect = document.getElementById('btn-annotator-rect');
        const btnUndo = document.getElementById('btn-annotator-undo');
        const btnCancel = document.getElementById('btn-annotator-cancel');
        const btnSave = document.getElementById('btn-annotator-save');

        const closeAnnotator = () => {
            modal?.classList.add('hidden');
            if (fabricCanvas) {
                fabricCanvas.dispose();
                fabricCanvas = null;
            }
        };

        btnCancel?.addEventListener('click', closeAnnotator);

        btnDraw?.addEventListener('click', () => {
            if (!fabricCanvas || !window.FabricAnnotator) return;
            fabricCanvas.isDrawingMode = true;
            const brush = new window.FabricAnnotator.PencilBrush(fabricCanvas);
            brush.color = '#ef4444';
            brush.width = 4;
            fabricCanvas.freeDrawingBrush = brush;
            btnDraw.classList.add('bg-rose-600', 'text-white', 'border-rose-600');
            btnDraw.classList.remove('bg-rose-50', 'text-rose-700');
        });

        btnRect?.addEventListener('click', () => {
            if (!fabricCanvas || !window.FabricAnnotator) return;
            fabricCanvas.isDrawingMode = false;
            btnDraw?.classList.remove('bg-rose-600', 'text-white', 'border-rose-600');
            btnDraw?.classList.add('bg-rose-50', 'text-rose-700');

            const rect = new window.FabricAnnotator.Rect({
                left: Math.max(20, fabricCanvas.getWidth() / 2 - 60),
                top: Math.max(20, fabricCanvas.getHeight() / 2 - 40),
                width: 120,
                height: 80,
                fill: 'rgba(239, 68, 68, 0.08)',
                stroke: '#ef4444',
                strokeWidth: 3,
                cornerColor: '#ef4444',
            });
            fabricCanvas.add(rect);
            fabricCanvas.setActiveObject(rect);
            fabricCanvas.renderAll();
        });

        btnUndo?.addEventListener('click', () => {
            if (!fabricCanvas) return;
            const objs = fabricCanvas.getObjects();
            if (objs.length > 0) {
                fabricCanvas.remove(objs[objs.length - 1]);
                fabricCanvas.renderAll();
            }
        });

        btnSave?.addEventListener('click', () => {
            if (!fabricCanvas) return;
            const el = fabricCanvas.toCanvasElement();
            el.toBlob((blob) => {
                if (!blob) return;
                const safeName = (currentFileName || 'screenshot.png').replace(/\.[^/.]+$/, '') + '-annotated.png';
                const file = new File([blob], safeName, { type: 'image/png' });

                if (currentTargetInputId) {
                    const inputEl = document.getElementById(currentTargetInputId);
                    if (inputEl) {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        inputEl.files = dt.files;
                    }
                }

                if (currentTargetPreviewId) {
                    const previewEl = document.getElementById(currentTargetPreviewId);
                    if (previewEl) {
                        previewEl.src = URL.createObjectURL(blob);
                        previewEl.classList.remove('hidden');
                    }
                }

                closeAnnotator();
            }, 'image/png');
        });

        window.openImageAnnotator = async function (imageUrl, targetInputId, targetPreviewId, fileName) {
            if (!imageUrl || !window.FabricAnnotator) return;

            currentTargetInputId = targetInputId;
            currentTargetPreviewId = targetPreviewId;
            currentFileName = fileName || 'screenshot.png';

            modal?.classList.remove('hidden');

            if (fabricCanvas) {
                fabricCanvas.dispose();
                fabricCanvas = null;
            }

            const { Canvas, FabricImage, PencilBrush } = window.FabricAnnotator;
            const img = await FabricImage.fromURL(imageUrl, { crossOrigin: 'anonymous' });

            const maxW = Math.min(720, window.innerWidth - 80);
            const maxH = Math.min(460, window.innerHeight - 220);
            const scale = Math.min(1, maxW / img.width, maxH / img.height);
            const width = Math.max(240, Math.round(img.width * scale));
            const height = Math.max(180, Math.round(img.height * scale));

            fabricCanvas = new Canvas('image-annotator-canvas', { width, height });
            img.scaleToWidth(width);
            fabricCanvas.backgroundImage = img;
            fabricCanvas.isDrawingMode = true;

            const brush = new PencilBrush(fabricCanvas);
            brush.color = '#ef4444';
            brush.width = 4;
            fabricCanvas.freeDrawingBrush = brush;
            fabricCanvas.renderAll();

            btnDraw?.classList.add('bg-rose-600', 'text-white', 'border-rose-600');
            btnDraw?.classList.remove('bg-rose-50', 'text-rose-700');
        };
    })();
</script>
