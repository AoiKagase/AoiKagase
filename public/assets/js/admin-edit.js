const body = document.querySelector('[data-editor-body]');
const output = document.querySelector('[data-preview-output]');
const uploadStatus = document.querySelector('[data-upload-status]');
const previewStatus = document.querySelector('[data-preview-status]');
const previewButton = document.querySelector('[data-preview]');
const uploadAlt = document.querySelector('[data-upload-alt]');
const csrf = document.querySelector('input[name="csrf"]').value;
const insert = (text) => { const start = body.selectionStart, end = body.selectionEnd; body.setRangeText(text, start, end, 'end'); body.focus(); };
const messageFor = (error, fallback) => error instanceof Error && error.name === 'Error' ? error.message : fallback;

previewButton.addEventListener('click', async () => {
  previewButton.disabled = true;
  output.setAttribute('aria-busy', 'true');
  previewStatus.textContent = 'プレビューを更新中です。';
  try {
    const response = await fetch('preview.php', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: new URLSearchParams({csrf, body: body.value}) });
    if (!response.ok) throw new Error('プレビューを更新できませんでした。もう一度お試しください。');
    const data = await response.json();
    if (typeof data.html !== 'string') throw new Error('プレビューを更新できませんでした。もう一度お試しください。');
    output.innerHTML = data.html;
    previewStatus.textContent = 'プレビューを更新しました。';
  } catch (error) {
    previewStatus.textContent = messageFor(error, 'プレビューを更新できませんでした。通信状態を確認して、もう一度お試しください。');
  } finally {
    output.removeAttribute('aria-busy');
    previewButton.disabled = false;
  }
});

document.querySelector('[data-upload-file]').addEventListener('change', async (event) => {
  const file = event.target.files[0];
  if (!file) return;
  uploadStatus.textContent = 'アップロード中です。';
  const data = new FormData();
  data.append('csrf', csrf);
  data.append('alt', uploadAlt.value.trim());
  data.append('file', file);
  try {
    const response = await fetch('upload.php', {method: 'POST', body: data});
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message || 'アップロードに失敗しました。');
    insert(result.markdown);
    uploadAlt.value = '';
    uploadStatus.textContent = '本文へ挿入しました: ' + result.name;
  } catch (error) {
    uploadStatus.textContent = messageFor(error, 'アップロードに失敗しました。通信状態を確認して、もう一度お試しください。');
  } finally {
    event.target.value = '';
  }
});

document.querySelector('[data-insert-card]').addEventListener('click', () => {
  const urlField = document.querySelector('[data-card-url]');
  const labelField = document.querySelector('[data-card-label]');
  try {
    const url = new URL(urlField.value);
    if (!/^https?:$/.test(url.protocol)) throw new Error();
    insert('[[card:' + url.href + (labelField.value.trim() ? '|' + labelField.value.trim() : '') + ']]');
    urlField.value = '';
    labelField.value = '';
  } catch {
    urlField.setCustomValidity('http:// または https:// のURLを入力してください。');
    urlField.reportValidity();
    urlField.setCustomValidity('');
  }
});
