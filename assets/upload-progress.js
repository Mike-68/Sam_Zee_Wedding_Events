(function () {
const maxVideoUploadBytes = 100 * 1024 * 1024;
const directUploadLimitBytes = 4 * 1024 * 1024;

function makeNoticeDismissible(notice) {
  if (notice.querySelector('.notice-dismiss')) {
    return;
  }

  notice.classList.add('notice-dismissible');
  const button = notice.ownerDocument.createElement('button');
  button.type = 'button';
  button.className = 'notice-dismiss';
  button.setAttribute('aria-label', 'Dismiss success message');
  button.textContent = '×';
  notice.append(button);
}

document.querySelectorAll('.notice.success').forEach(makeNoticeDismissible);
document.addEventListener('click', function (event) {
  const button = event.target.closest && event.target.closest('.notice-dismiss');
  if (button) {
    button.closest('.notice-dismissible').remove();
  }
});

document.querySelectorAll('form[enctype="multipart/form-data"]').forEach(function (form) {
  const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));
  if (!fileInputs.length) {
    return;
  }

  const panel = document.createElement('div');
  panel.className = 'upload-progress';
  panel.hidden = true;

  const label = document.createElement('div');
  label.className = 'upload-progress__label';

  const status = document.createElement('span');
  status.setAttribute('role', 'status');
  status.setAttribute('aria-live', 'polite');

  const percentage = document.createElement('strong');
  percentage.textContent = '0%';
  label.append(status, percentage);

  const bar = document.createElement('progress');
  bar.max = 100;
  bar.value = 0;
  bar.setAttribute('aria-label', 'Video upload progress');

  panel.append(label, bar);
  const submitButton = form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
  if (submitButton) {
    form.insertBefore(panel, submitButton.closest('.admin-actions') || submitButton);
  } else {
    form.append(panel);
  }

  form.addEventListener('submit', function (event) {
    if (form.dataset.directUploadComplete === 'true') {
      return;
    }

    const videoFile = fileInputs
      .map(function (input) { return input.files && input.files[0]; })
      .find(function (file) {
        return file && (/^video\//i.test(file.type) || /\.(mp4|mov|webm)$/i.test(file.name));
      });

    if (!videoFile) {
      return;
    }

    if (videoFile.size > maxVideoUploadBytes) {
      event.preventDefault();
      panel.hidden = false;
      bar.value = 0;
      percentage.textContent = '0%';
      status.classList.add('upload-progress__error');
      status.textContent = 'This video is about ' + Math.round(videoFile.size / 1000000)
        + ' MB. The maximum allowed size is 100 MB. Compress or trim it and try again.';
      return;
    }

    if (videoFile.size > directUploadLimitBytes && form.dataset.mediaFolder && window.VercelBlob) {
      event.preventDefault();
      form.dataset.uploading = 'true';
      panel.hidden = false;
      bar.value = 0;
      percentage.textContent = '0%';
      status.classList.remove('upload-progress__error');
      status.textContent = 'Uploading video directly…';

      const submitButton = form.querySelector('button[type="submit"], button:not([type])');
      if (submitButton) {
        submitButton.disabled = true;
      }

      window.VercelBlob.upload(form.dataset.mediaFolder + '/' + videoFile.name, videoFile, {
        access: 'public',
        handleUploadUrl: 'blob-upload.php',
        clientPayload: JSON.stringify({ folder: form.dataset.mediaFolder }),
        onUploadProgress: function (progress) {
          const value = Math.min(100, Math.floor(progress.percentage));
          bar.value = value;
          percentage.textContent = value + '%';
          status.textContent = 'Uploading video directly…';
        },
      }).then(function (blob) {
        let hiddenInput = form.querySelector('input[name="media_blob_url"]');
        if (!hiddenInput) {
          hiddenInput = document.createElement('input');
          hiddenInput.type = 'hidden';
          hiddenInput.name = 'media_blob_url';
          form.append(hiddenInput);
        }
        hiddenInput.value = blob.url;
        fileInputs.forEach(function (input) {
          input.disabled = true;
        });
        form.dataset.directUploadComplete = 'true';
        status.textContent = 'Video uploaded. Processing…';
        if (submitButton) {
          submitButton.disabled = false;
        }
        form.requestSubmit(submitButton);
      }).catch(function (error) {
        form.dataset.uploading = 'false';
        status.classList.add('upload-progress__error');
        status.textContent = error && error.message ? error.message : 'The video upload failed.';
        if (submitButton) {
          submitButton.disabled = false;
        }
      });
      return;
    }

    event.preventDefault();
    if (form.dataset.uploading === 'true') {
      return;
    }

    form.dataset.uploading = 'true';
    panel.hidden = false;
    bar.value = 0;
    percentage.textContent = '0%';
    status.classList.remove('upload-progress__error');
    status.textContent = 'Uploading video…';

    const buttons = Array.from(form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]'));
    const previousDisabledStates = buttons.map(function (button) {
      const wasDisabled = button.disabled;
      button.disabled = true;
      return wasDisabled;
    });

    function finishWithError(message) {
      status.classList.add('upload-progress__error');
      status.textContent = message;
      form.dataset.uploading = 'false';
      buttons.forEach(function (button, index) {
        button.disabled = previousDisabledStates[index];
      });
    }

    const request = new XMLHttpRequest();
    request.open(form.getAttribute('method') || 'POST', form.getAttribute('action') || window.location.href);

    request.upload.addEventListener('progress', function (progressEvent) {
      if (!progressEvent.lengthComputable) {
        return;
      }

      const value = Math.min(100, Math.floor(progressEvent.loaded / progressEvent.total * 100));
      bar.value = value;
      percentage.textContent = value + '%';
      status.textContent = 'Uploading video…';
    });

    request.upload.addEventListener('load', function () {
      bar.value = 100;
      percentage.textContent = '100%';
      status.textContent = 'Video uploaded. Processing…';
    });

    request.addEventListener('load', function () {
      const contentType = request.getResponseHeader('Content-Type') || '';
      if (!contentType.toLowerCase().includes('text/html') || !request.responseText) {
        finishWithError('The upload response could not be displayed. Refresh the page to check the result.');
        return;
      }

      const responseDocument = new DOMParser().parseFromString(request.responseText, 'text/html');
      if (request.status >= 200
        && request.status < 400
        && !responseDocument.querySelector('.notice.error')) {
        const adminWrap = responseDocument.querySelector('.admin-wrap');
        if (adminWrap && !responseDocument.querySelector('.upload-success')) {
          const notice = responseDocument.createElement('div');
          notice.className = 'notice success upload-success';
          notice.setAttribute('role', 'status');
          notice.textContent = 'Video uploaded successfully.';
          const pageHeader = adminWrap.querySelector('.admin-page-header');
          if (pageHeader) {
            pageHeader.insertAdjacentElement('afterend', notice);
          } else {
            adminWrap.prepend(notice);
          }
        }
      }

      responseDocument.querySelectorAll('.notice.success').forEach(makeNoticeDismissible);
      if (request.responseURL && request.responseURL !== window.location.href) {
        window.history.replaceState(null, '', request.responseURL);
      }
      document.open();
      document.write('<!doctype html>' + responseDocument.documentElement.outerHTML);
      document.close();
    });

    request.addEventListener('error', function () {
      finishWithError('The video upload failed. Check your connection and try again.');
    });

    request.addEventListener('abort', function () {
      finishWithError('The video upload was cancelled.');
    });

    request.send(new FormData(form));
  });
});
})();
