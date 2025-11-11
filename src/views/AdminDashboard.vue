<template>
  <div class="container mt-5">
    <h2 class="text-center mb-4">🔗 Dashboard Admin Short Link</h2>

    <div v-if="loading" class="text-center">
      <p>Memuat data short link...</p>
    </div>

    <div v-else-if="error" class="alert alert-danger">
      <p>Terjadi kesalahan saat memuat data:</p>
      <strong>{{ error }}</strong>
      <button @click="fetchLinks" class="btn btn-sm btn-outline-danger ms-3">Coba Lagi</button>
    </div>

    <div v-else-if="shortLinks.length === 0" class="alert alert-info">
      <p>Tidak ada short link yang ditemukan di server.</p>
    </div>

    <div v-else class="table-responsive">
      <table class="table table-striped table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Kode Pendek</th>
            <th>Short Link</th>
            <th>File Asli</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(link, index) in shortLinks" :key="link.code">
            <td>{{ index + 1 }}</td>
            <td><strong>{{ link.code }}</strong></td>
            <td>
              <a :href="link.short_link" target="_blank">{{ link.short_link }}</a>
              <button @click="copyLink(link.short_link)" class="btn-copy">Salin</button>
            </td>
            <td>{{ link.original_file }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const shortLinks = ref([]);
const loading = ref(true);
const error = ref(null);

const ADMIN_API_URL = import.meta.env.VITE_API_BASE_URL + '/shortlinks.php';

/**
 * Mengambil data short link dari endpoint PHP
 */
const fetchLinks = async () => {
  loading.value = true;
  error.value = null;
  shortLinks.value = [];

  try {
    const response = await fetch(ADMIN_API_URL);

    if (!response.ok) {
      throw new Error(`Gagal mengambil data. Status HTTP: ${response.status}`);
    }

    // Mengasumsikan PHP mengembalikan data dalam format JSON
    const data = await response.json();

    // Periksa apakah data valid dan merupakan array
    if (Array.isArray(data)) {
      shortLinks.value = data;
    } else {
      throw new Error("Format data yang diterima tidak valid.");
    }

  } catch (err) {
    console.error("Error fetching short links:", err);
    error.value = err.message;
  } finally {
    loading.value = false;
  }
};

/**
 * Menyalin link ke clipboard
 */
const copyLink = (link) => {
  navigator.clipboard.writeText(link)
    .then(() => {
      alert(`"${link}" berhasil disalin!`);
    })
    .catch(err => {
      console.error('Gagal menyalin:', err);
      alert('Gagal menyalin tautan. Pastikan browser Anda mendukung Clipboard API.');
    });
};

onMounted(() => {
  fetchLinks();
});
</script>

<style scoped>
.container {
  max-width: 900px;
  margin: 0 auto;
}

.btn-copy {
  margin-left: 10px;
  padding: 3px 8px;
  font-size: 12px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

.btn-copy:hover {
  background-color: #0056b3;
}
</style>
