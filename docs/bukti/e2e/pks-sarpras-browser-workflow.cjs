const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

async function login(context, username, expectedPath) {
  const page = await context.newPage();
  await page.goto(`${baseUrl}/masuk`);
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === expectedPath, { timeout: 15000 });
  return page;
}

async function archiveThroughUi(page, article) {
  const form = article.locator('form[data-konfirmasi]');
  const action = await form.getAttribute('action');
  page.once('dialog', (dialog) => dialog.accept());
  await Promise.all([
    page.waitForNavigation(),
    form.getByRole('button', { name: 'Arsipkan' }).click(),
  ]);
  return action;
}

async function restoreCondition(context, fixture) {
  const restore = await context.request.post(fixture.action, {
    form: {
      _token: fixture.token,
      _method: 'PUT',
      _sarpras_kelas: fixture.classId,
      kapasitas: fixture.original.kapasitas,
      kondisi_ruang: fixture.original.kondisi_ruang,
      keterangan_kondisi: fixture.original.keterangan_kondisi,
    },
  });
  assert.equal(restore.status(), 200);
  assert.ok((await restore.text()).includes('Kondisi dan kapasitas kelas berhasil disimpan.'));

  const response = await fixture.page.goto(`${baseUrl}/sarpras/kondisi-kelas?kelas=${fixture.classId}`);
  assert.equal(response.status(), 200);
  const restoredRow = fixture.page.locator(`#form-kondisi-kelas-${fixture.classId}`).locator('xpath=ancestor::tr');
  assert.equal(await restoredRow.locator('input[name="kapasitas"]').inputValue(), fixture.original.kapasitas);
  assert.equal(await restoredRow.locator('select[name="kondisi_ruang"]').inputValue(), fixture.original.kondisi_ruang);
  assert.equal(await restoredRow.locator('textarea[name="keterangan_kondisi"]').inputValue(), fixture.original.keterangan_kondisi);
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const sarprasContext = await browser.newContext();
  const teacherContext = await browser.newContext();
  const studentContext = await browser.newContext();
  let conditionRestore;
  let announcementTitle;
  let announcementArchiveAction;
  let announcementArchived = false;
  let announcementToken;

  try {
    const sarprasPage = await login(sarprasContext, 'demo_pks_sarpras', '/sarpras');
    let response = await sarprasPage.goto(`${baseUrl}/sarpras/kondisi-kelas`);
    assert.equal(response.status(), 200);

    const rows = sarprasPage.locator('[data-sarpras-condition-row]');
    const rowCount = await rows.count();
    assert.ok(rowCount > 0, 'No active class is available for the facilities workflow.');

    let selectedRow;
    let selectedRowIndex = -1;
    for (let index = 0; index < rowCount; index++) {
      const row = rows.nth(index);
      const condition = await row.locator('select[name="kondisi_ruang"]').inputValue();
      const notes = await row.locator('textarea[name="keterangan_kondisi"]').inputValue();
      if (condition === 'baik' || notes.trim() !== '') {
        selectedRow = row;
        selectedRowIndex = index;
        break;
      }
    }
    assert.ok(selectedRow, 'No class has a safely restorable condition value.');

    const form = selectedRow.locator('form[id^="form-kondisi-kelas-"]');
    const classId = (await form.locator('input[name="_sarpras_kelas"]').inputValue()).trim();
    const action = await form.getAttribute('action');
    const token = await form.locator('input[name="_token"]').inputValue();
    const original = {
      kapasitas: await selectedRow.locator('input[name="kapasitas"]').inputValue(),
      kondisi_ruang: await selectedRow.locator('select[name="kondisi_ruang"]').inputValue(),
      keterangan_kondisi: await selectedRow.locator('textarea[name="keterangan_kondisi"]').inputValue(),
    };
    conditionRestore = { page: sarprasPage, action, token, classId, original };

    response = await sarprasPage.goto(`${baseUrl}/sarpras`);
    assert.equal(response.status(), 200);
    const attentionStat = sarprasPage.locator('[data-motion-card]').filter({ hasText: 'Ruang perlu perhatian' });
    const attentionBefore = Number(await attentionStat.locator('.text-2xl').innerText());

    const invalidCondition = await sarprasContext.request.post(action, {
      headers: { referer: `${baseUrl}/sarpras/kondisi-kelas?kelas=${classId}` },
      form: {
        _token: token,
        _method: 'PUT',
        _sarpras_kelas: classId,
        kapasitas: original.kapasitas,
        kondisi_ruang: 'kerusakan',
        keterangan_kondisi: '',
      },
    });
    const invalidBody = await invalidCondition.text();
    assert.equal(invalidCondition.status(), 200);
    assert.ok(invalidBody.includes('Keterangan wajib diisi untuk kondisi selain normal / baik.'));
    console.log('sarpras_condition_invalid_note=PASS status=200 validation=PASS');

    const updatedCapacity = String(Number(original.kapasitas) === 100 ? 99 : Number(original.kapasitas) + 1);
    response = await sarprasContext.request.post(action, {
      form: {
        _token: token,
        _method: 'PUT',
        _sarpras_kelas: classId,
        kapasitas: updatedCapacity,
        kondisi_ruang: original.kondisi_ruang,
        keterangan_kondisi: original.keterangan_kondisi,
      },
    });
    assert.equal(response.status(), 200);
    assert.ok((await response.text()).includes('Kondisi dan kapasitas kelas berhasil disimpan.'));
    await sarprasPage.goto(`${baseUrl}/sarpras/kondisi-kelas?kelas=${classId}`);
    let updatedRow = sarprasPage.locator('[data-sarpras-condition-row]').nth(selectedRowIndex);
    assert.equal(await updatedRow.locator('input[name="kapasitas"]').inputValue(), updatedCapacity);
    assert.equal(await updatedRow.locator('select[name="kondisi_ruang"]').inputValue(), original.kondisi_ruang);
    console.log(`sarpras_capacity_write_readback=PASS class_id=${classId}`);

    const note = `E2E FIKTIF - pemeriksaan fasilitas ${Date.now()}`;
    const conditionCases = [
      { value: 'baik', note: '' },
      { value: 'kerusakan', note },
      { value: 'penambahan_fasilitas', note: `${note} - penambahan` },
      { value: 'perbaikan', note: `${note} - perbaikan` },
      { value: 'kebersihan', note: `${note} - kebersihan` },
    ];

    for (const conditionCase of conditionCases) {
      response = await sarprasContext.request.post(action, {
        form: {
          _token: token,
          _method: 'PUT',
          _sarpras_kelas: classId,
          kapasitas: updatedCapacity,
          kondisi_ruang: conditionCase.value,
          keterangan_kondisi: conditionCase.note,
        },
      });
      assert.equal(response.status(), 200);
      assert.ok((await response.text()).includes('Kondisi dan kapasitas kelas berhasil disimpan.'));

      await sarprasPage.goto(`${baseUrl}/sarpras/kondisi-kelas?kelas=${classId}`);
      updatedRow = sarprasPage.locator('[data-sarpras-condition-row]').nth(selectedRowIndex);
      assert.equal(await updatedRow.locator('input[name="kapasitas"]').inputValue(), updatedCapacity);
      assert.equal(await updatedRow.locator('select[name="kondisi_ruang"]').inputValue(), conditionCase.value);
      assert.equal(await updatedRow.locator('textarea[name="keterangan_kondisi"]').inputValue(), conditionCase.note);
      console.log(`sarpras_condition_write_readback=${conditionCase.value}=PASS class_id=${classId}`);

      response = await sarprasPage.goto(`${baseUrl}/sarpras`);
      assert.equal(response.status(), 200);
      const attentionAfter = Number(await sarprasPage.locator('[data-motion-card]')
        .filter({ hasText: 'Ruang perlu perhatian' })
        .locator('.text-2xl').innerText());
      const expectedAttention = attentionBefore
        + (conditionCase.value === 'baik' ? 0 : 1)
        - (original.kondisi_ruang === 'baik' ? 0 : 1);
      assert.equal(attentionAfter, expectedAttention);
      const attentionSection = sarprasPage.locator('section.card')
        .filter({ has: sarprasPage.getByRole('heading', { name: 'Ruang perlu perhatian', exact: true }) });
      if (conditionCase.note) {
        assert.ok((await attentionSection.innerText()).includes(conditionCase.note));
      }
      console.log(`sarpras_dashboard_condition_sync=${conditionCase.value}=PASS`);
    }

    response = await sarprasPage.goto(`${baseUrl}/pengumuman`);
    assert.equal(response.status(), 200);
    const staleAnnouncements = sarprasPage.locator('article').filter({ hasText: 'E2E SARPRAS ' });
    while (true) {
      let activeStaleAnnouncement;
      for (let index = 0; index < await staleAnnouncements.count(); index++) {
        const staleArticle = staleAnnouncements.nth(index);
        if (await staleArticle.locator('form[data-konfirmasi]').count()) {
          activeStaleAnnouncement = staleArticle;
          break;
        }
      }
      if (!activeStaleAnnouncement) break;
      await archiveThroughUi(sarprasPage, activeStaleAnnouncement);
    }

    const announcementForm = sarprasPage.locator('form[data-announcement-target-form]');
    announcementToken = await announcementForm.locator('input[name="_token"]').inputValue();
    const now = await announcementForm.locator('input[name="mulai_tayang"]').inputValue();
    announcementTitle = `E2E SARPRAS ${Date.now()}`;

    const invalidAnnouncement = await sarprasContext.request.post(`${baseUrl}/pengumuman`, {
      headers: { referer: `${baseUrl}/pengumuman` },
      form: {
        _token: announcementToken,
        judul: announcementTitle,
        isi: 'Konten uji fiktif tanpa sasaran.',
        status: 'tayang',
        target_semua: '0',
        mulai_tayang: now,
      },
    });
    assert.equal(invalidAnnouncement.status(), 200);
    assert.ok((await invalidAnnouncement.text()).includes('Pilih sasaran role atau kelas, atau pilih semua pengguna.'));
    console.log('sarpras_announcement_missing_target=PASS validation=PASS');

    await announcementForm.locator('input[name="judul"]').fill(announcementTitle);
    await announcementForm.locator('textarea[name="isi"]').fill('Pengumuman fiktif khusus uji alur sasaran siswa.');
    const studentRole = await announcementForm.locator('[data-announcement-role-target]').evaluateAll((inputs) =>
      inputs.find((input) => input.closest('label')?.innerText.trim().toLowerCase() === 'siswa')?.value
    );
    assert.ok(studentRole, 'The role selector does not contain the student role.');
    await announcementForm.locator(`[data-announcement-role-target][value="${studentRole}"]`).check();
    await announcementForm.locator('input[data-announcement-all-targets]').uncheck();

    await Promise.all([
      sarprasPage.waitForNavigation(),
      announcementForm.getByRole('button', { name: 'Simpan pengumuman' }).click(),
    ]);
    assert.ok((await sarprasPage.locator('body').innerText()).includes('Pengumuman berhasil disimpan.'));
    const announcement = sarprasPage.locator('article').filter({ hasText: announcementTitle });
    assert.equal(await announcement.count(), 1);
    announcementArchiveAction = await announcement.locator('form[data-konfirmasi]').getAttribute('action');
    assert.ok(announcementArchiveAction);
    console.log('sarpras_announcement_target_student=PASS create_readback=PASS');

    const teacherPage = await login(teacherContext, 'demo_guru_mapel', '/guru');
    response = await teacherPage.goto(`${baseUrl}/pengumuman`);
    assert.equal(response.status(), 200);
    assert.ok(!(await teacherPage.locator('body').innerText()).includes(announcementTitle));

    const teacherToken = await teacherPage.locator('input[name="_token"]').first().getAttribute('value');
    assert.ok(teacherToken);
    const unauthorizedArchive = await teacherContext.request.post(new URL(announcementArchiveAction, baseUrl).toString(), {
      form: { _token: teacherToken, _method: 'PATCH' },
    });
    assert.equal(unauthorizedArchive.status(), 403);
    console.log('sarpras_announcement_teacher_scope=PASS unauthorized_archive=403');

    const studentPage = await login(studentContext, 'demo_siswa', '/siswa');
    response = await studentPage.goto(`${baseUrl}/pengumuman`);
    assert.equal(response.status(), 200);
    assert.ok((await studentPage.locator('body').innerText()).includes(announcementTitle));
    console.log('sarpras_announcement_student_scope=PASS');

    await archiveThroughUi(sarprasPage, announcement);
    const archivedAnnouncement = sarprasPage.locator('article').filter({ hasText: announcementTitle });
    assert.equal(await archivedAnnouncement.count(), 1);
    assert.ok((await archivedAnnouncement.innerText()).toLowerCase().includes('arsip'));
    announcementArchived = true;
    response = await studentPage.reload();
    assert.equal(response.status(), 200);
    assert.ok(!(await studentPage.locator('body').innerText()).includes(announcementTitle));
    console.log('sarpras_announcement_archive_scope=PASS archived_hidden_from_student=PASS');

    if (conditionRestore) {
      await restoreCondition(sarprasContext, conditionRestore);
      console.log('sarpras_condition_fixture_restored_readback=PASS');
      conditionRestore = null;
      response = await sarprasPage.goto(`${baseUrl}/sarpras`);
      assert.equal(response.status(), 200);
      const restoredAttention = Number(await sarprasPage.locator('[data-motion-card]')
        .filter({ hasText: 'Ruang perlu perhatian' })
        .locator('.text-2xl').innerText());
      const restoredSection = sarprasPage.locator('section.card')
        .filter({ has: sarprasPage.getByRole('heading', { name: 'Ruang perlu perhatian', exact: true }) });
      assert.equal(restoredAttention, attentionBefore);
      assert.ok(!(await restoredSection.innerText()).includes(note));
      console.log('sarpras_dashboard_condition_restore=PASS');
    }
  } finally {
    try {
      if (conditionRestore) {
        await restoreCondition(sarprasContext, conditionRestore);
        console.log('sarpras_condition_fixture_restored_in_finally_readback=PASS');
      }
      if (announcementArchiveAction && !announcementArchived && announcementToken) {
        const cleanup = await sarprasContext.request.post(
          new URL(announcementArchiveAction, baseUrl).toString(),
          { form: { _token: announcementToken, _method: 'PATCH' } }
        );
        assert.equal(cleanup.status(), 200);
        assert.ok((await cleanup.text()).includes('Pengumuman berhasil diarsipkan.'));
        console.log('sarpras_announcement_cleanup=PASS');
      }
    } finally {
      await studentContext.close();
      await teacherContext.close();
      await sarprasContext.close();
      await browser.close();
    }
  }
})().catch((error) => {
  console.error(`pks-sarpras-browser-workflow=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
