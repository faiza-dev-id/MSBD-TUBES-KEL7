const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const screenshot = process.env.E2E_PPDB_SCREENSHOT;

if (!process.env.PLAYWRIGHT_NODE_MODULES || !screenshot) {
  throw new Error('PLAYWRIGHT_NODE_MODULES and E2E_PPDB_SCREENSHOT are required.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  let failures = 0;
  const check = (name, passed, details = '') => {
    checks++;
    console.log(`${name}=${passed ? 'PASS' : 'FAIL'}${details ? ` ${details}` : ''}`);
    if (!passed) failures++;
  };

  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const submittedRequests = [];
    page.on('request', (request) => {
      if (request.method() !== 'GET' && request.method() !== 'HEAD') {
        submittedRequests.push(`${request.method()} ${new URL(request.url()).pathname}`);
      }
    });

    const response = await page.goto(`${baseUrl}/ppdb`, { waitUntil: 'networkidle' });
    check('ppdb_form_loads', response?.status() === 200, `http=${response?.status()}`);

    const inputs = page.locator('[data-file-dropzone-input]');
    const inputCount = await inputs.count();
    const labels = await inputs.evaluateAll((elements) => elements.map((input) => ({
      name: input.dataset.nama,
      accept: input.accept,
      required: input.dataset.wajib === '1',
    })));
    check('four_document_dropzones', inputCount === 4
      && labels.map((item) => item.name).join('|')
        === 'Kartu Keluarga|Akta Kelahiran|Ijazah / SKL|Pas Foto 3x4'
      && labels.every((item) => item.accept === '.pdf,.jpg,.jpeg,.png'),
    JSON.stringify(labels));

    const noClassOptions = await page.locator('#kelas_tujuan option').count() <= 1;
    check('empty_target_not_silently_substituted', noClassOptions
      && await page.getByRole('alert').filter({ hasText: 'Kelas aktif belum tersedia' }).isVisible());

    // Tampilkan langkah unggah hanya untuk menguji widget; formulir tidak dikirim.
    await page.locator('[data-step="2"]').evaluate((step) => step.classList.remove('hidden'));
    const fixture = (name, mimeType, content) => ({
      name,
      mimeType,
      buffer: Buffer.from(content),
    });
    const fixtures = [
      fixture('kk-e2e-fiktif.pdf', 'application/pdf', '%PDF-1.4\nfiktif\n%%EOF\n'),
      fixture('akta-e2e-fiktif.pdf', 'application/pdf', '%PDF-1.4\nfiktif\n%%EOF\n'),
      fixture('ijazah-e2e-fiktif.jpg', 'image/jpeg', 'fiktif-jpg'),
      fixture('pas-foto-e2e-fiktif.png', 'image/png', 'fiktif-png'),
    ];

    await inputs.nth(0).setInputFiles(fixtures[0]);
    check('chooser_updates_file_name_and_state',
      await inputs.nth(0).locator('xpath=..').locator('[data-file-name]').textContent()
        === fixtures[0].name
      && await inputs.nth(0).locator('xpath=..').locator('[data-file-dropzone-empty]').isHidden()
      && await inputs.nth(0).locator('xpath=..').locator('[data-file-dropzone-selected]').isVisible());

    const dragState = await inputs.nth(1).evaluate((input, fileData) => {
      const dropzone = input.closest('[data-file-dropzone]');
      const file = new File([fileData.content], fileData.name, { type: fileData.mimeType });
      const transfer = new DataTransfer();
      transfer.items.add(file);
      dropzone.dispatchEvent(new DragEvent('dragenter', { bubbles: true, dataTransfer: transfer }));
      dropzone.dispatchEvent(new DragEvent('dragover', { bubbles: true, cancelable: true, dataTransfer: transfer }));
      const isDragover = dropzone.classList.contains('is-dragover');
      dropzone.dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: transfer }));
      return {
        isDragover,
        clearedAfterDrop: !dropzone.classList.contains('is-dragover'),
        fileName: dropzone.querySelector('[data-file-name]').textContent,
        emptyHidden: dropzone.querySelector('[data-file-dropzone-empty]').hidden,
      };
    }, {
      name: fixtures[1].name,
      mimeType: fixtures[1].mimeType,
      content: 'fiktif-pdf',
    });
    check('drag_and_drop_updates_file', dragState.isDragover
      && dragState.clearedAfterDrop
      && dragState.fileName === fixtures[1].name
      && dragState.emptyHidden,
    JSON.stringify(dragState));

    for (const index of [2, 3]) {
      await inputs.nth(index).setInputFiles(fixtures[index]);
      const selectedName = await inputs.nth(index)
        .locator('xpath=..')
        .locator('[data-file-name]')
        .textContent();
      check(`chooser_accepts_${index === 2 ? 'jpg' : 'png'}`, selectedName === fixtures[index].name,
        selectedName || 'no filename');
    }

    await page.screenshot({ path: screenshot, fullPage: true });
    check('form_not_submitted', submittedRequests.length === 0
      && new URL(page.url()).pathname === '/ppdb',
    `non_get_requests=${submittedRequests.length}`);
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`ppdb-dropzone-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
