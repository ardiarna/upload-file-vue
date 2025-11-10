<template>
  <div class="kontener-utama" @dragover.prevent @drop.prevent="handleDrop">
    <div v-if="selectedFile == null" class="kontener-pilih">
      <i class="bi bi-upload"></i>
      <input type="file" id="fileInput" @change="handleFileSelect" hidden />
      <label style="margin-top: 15px">Seret dan lepas file ke sini</label>
      <label style="margin-bottom: 10px">atau</label>
      <button @click="triggerFileInput" style="margin-bottom: 30px">Pilih File</button>
    </div>
    <div v-else class="kontener-pilih">
      <button @click="closeFile" class="close-btn"><i class="bi-x-circle"></i></button>
      <label>{{ selectedFile?.name }}</label>
      <label v-if="fileSize" style="font-size: small; color: grey; margin-bottom: 30px">
        Ukuran: {{ fileSize }}
      </label>
      <button @click="uploadFile" v-show="uploadProgress == 0" class="upload-btn">
        Submit File
      </button>
    </div>
    <div v-if="uploadProgress > 0" style="margin-top: 30px">
      Progres unggah:
      <div class="progress-container">
        <div class="progress-bar" :style="{ width: uploadProgress + '%' }"></div>
        <span class="progress-text">{{ uploadProgress }}%</span>
      </div>
    </div>
    <div v-if="uploadMessage" :class="['upload-message', uploadMessage.type]" v-html="uploadMessage.text"></div>
  </div>
  <div class="dv-info">
    <span>Ukuran maksimum: 500MB</span>
  </div>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'

const selectedFile = ref(null)
const filePreview = ref(null)
const uploadProgress = ref(0)
const uploadMessage = ref(null)
const chunkSize = 2 * 1024 * 1024 // 2 MB per chunk

const fileSize = computed(() => {
  return selectedFile.value ? formatFileSize(selectedFile.value.size) : null
})

function triggerFileInput() {
  document.getElementById('fileInput').click()
}

function handleFileSelect(event) {
  const file = event.target.files[0]
  processFile(file)
}

function handleDrop(event) {
  const file = event.dataTransfer.files[0]
  processFile(file)
}

function processFile(file) {
  if (!file) return
  const maxFileSizeMB = 500
  const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2) // Konversi ukuran file ke MB

  if (fileSizeMB > maxFileSizeMB) {
    uploadMessage.value = {
      text: `Ukuran file ${file.name} adalah ${fileSizeMB}MB.<br>Batas maksimum file yang dapat diunggah adalah ${maxFileSizeMB}MB.`,
      type: 'error',
    }
    return
  }
  uploadMessage.value = null
  selectedFile.value = file
  if (file.type.startsWith('image/')) {
    filePreview.value = URL.createObjectURL(file)
  } else {
    filePreview.value = file.name
  }
}

async function uploadFile() {
  if (!selectedFile.value) return

  uploadMessage.value = null
  uploadProgress.value = 0
  const file = selectedFile.value
  const totalChunks = Math.ceil(file.size / chunkSize)

  let currentChunk = 0
  let offset = 0
  let response = null
  while (currentChunk < totalChunks) {
    const chunk = file.slice(offset, offset + chunkSize)
    const formData = new FormData()
    formData.append('file', chunk)
    formData.append('chunkIndex', currentChunk)
    formData.append('totalChunks', totalChunks)
    formData.append('fileName', file.name)
    try {
      response = await uploadChunk(formData)
      if (response.error) {
        throw new Error(response.message)
      }
      uploadProgress.value = Math.round(((currentChunk + 1) / totalChunks) * 100)
      currentChunk++
      offset += chunkSize
    } catch (error) {
      uploadMessage.value = { text: error.message || 'Pengunggahan file gagal!', type: 'error' }
      uploadProgress.value = 0
      return
    }
  }

  uploadMessage.value = {
    text: `${response.message}<br><br>
      Tautan untuk email:<br>
      <a href="${response.path}" style="font-size: 20px;">${response.path}</a>
      <button class="copy-btn">
        Salin tautan
      </button>
      <div style="padding-top: 10px; font-size: small; color: grey;">Diunggah ${response.file_size}</div>`,
    type: 'success',
  }

  nextTick(() => {
    const copyBtn = document.querySelector('.copy-btn')
    if (copyBtn) {
      copyBtn.addEventListener('click', () => {
        copyToClipboard(response.path)
      })
    }
  })
}

function uploadChunk(formData) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest()
    xhr.open('POST', 'http://localhost/upload-file-vue/scripts/upload-new.php', true) //dev
    // xhr.open('POST', 'upload-new.php', true) //build-production

    xhr.onload = function () {
      if (xhr.status === 200) {
        try {
          const response = JSON.parse(xhr.responseText)
          resolve(response)
        } catch (e) {
          console.error('Parsing error:', e)
          resolve({ message: 'File berhasil diunggah', file_name: '', file_size: '', path: '' })
        }
      } else {
        try {
          const response = JSON.parse(xhr.responseText)
          reject({ message: response.message || 'Pengunggahan file gagal!' })
        } catch {
          reject({ message: 'Pengunggahan file gagal!' })
        }
      }
    }

    xhr.onerror = function () {
      reject({ message: 'Terjadi kesalahan saat mengunggah file' })
    }

    xhr.send(formData)
  })
}

function closeFile() {
  selectedFile.value = null
  uploadProgress.value = 0
  uploadMessage.value = null
}

function copyToClipboard(isi) {
  navigator.clipboard
    .writeText(isi)
    .then(() => {
      alert(`${isi} telah disalin ke clipboard`)
    })
    .catch((error) => {
      console.error('Gagal menyalin tautan:', error)
      alert('Gagal menyalin tautan. Coba lagi.')
    })
}

function formatFileSize(bytes) {
  if (bytes >= 1073741824) {
    return (bytes / 1073741824).toFixed(2) + ' GB'
  } else if (bytes >= 1048576) {
    return (bytes / 1048576).toFixed(2) + ' MB'
  } else if (bytes >= 1024) {
    return (bytes / 1024).toFixed(2) + ' KB'
  }
  return bytes + ' bytes'
}
</script>

<style scoped>
label {
  color: #6b788e;
  font-size: 15px;
  font-weight: bold;
}

button {
  border: none;
  background-color: #0080ff;
  color: white;
  border-radius: 20px;
  padding: 5px 20px;
  font-size: 15px;
  font-weight: bold;
  cursor: pointer;
  max-width: 150px;
  min-height: 40px;
}

button:hover {
  background-color: #0050ff;
}

.close-btn {
  position: absolute;
  top: 2px;
  right: 2px;
  color: black;
  background-color: white;
  padding: 3px 5px;
  border-radius: 50%;
  min-height: auto;
}

.close-btn:hover {
  background-color: #f99999;
}

.upload-btn {
  background-color: #13a42e;
  margin-bottom: 30px;
}

.upload-btn:hover {
  background-color: #0f9327;
}

:deep(.copy-btn) {
  border: none;
  cursor: pointer;
  width: 70px;
  height: 20px;
  background-color: #cecece;
  font-size: 10px;
  border-radius: 30px;
  margin-left: 15px;
  color: white;
}

:deep(.copy-btn:hover) {
  background-color: #a29f9f;
}

.kontener-utama {
  position: relative;
  border: 2px dashed #0080ff;
  background-color: #f2f7ff;
  border-radius: 10px;
  padding: 40px 10px 10px;
  transition: all 0.3s ease-in-out;
}

.kontener-pilih {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.dv-info {
  display: flex;
  justify-content: end;
  margin-top: 10px;
  color: grey;
  font-size: small;
}

.bi {
  font-size: 3rem;
  color: #6b788e;
  text-shadow: 0 0 1px black;
}

.progress-container {
  width: 100%;
  background-color: white;
  border-radius: 5px;
  margin-top: 10px;
  height: 20px;
  border: 1px solid #ccc;
  position: relative;
}

.progress-bar {
  height: 100%;
  background-color: #0080ff;
  border-radius: 5px;
  transition: width 0.3s ease-in-out;
}

.progress-text {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: #000;
  font-weight: bold;
}

.upload-message {
  margin-top: 20px;
  padding: 20px;
  border-radius: 3px;
}

.upload-message.success {
  background-color: #bbffcc;
}

.upload-message.error {
  color: white;
  background-color: #f44336;
}

:deep(.upload-message a) {
  word-wrap: break-word;
  /* Memungkinkan kata panjang untuk dibungkus ke baris berikutnya */
  word-break: break-all;
  /* Memecah kata panjang jika perlu */
}
</style>
