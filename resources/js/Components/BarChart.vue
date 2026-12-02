<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import Chart from 'chart.js/auto';

// Komponen dipakai ulang: label, jumlah, dan judul dikirim dari induk
const props = defineProps({
    label: Array,
    jumlah: Array,
    judul: { type: String, default: 'Jumlah' },
});

const kanvas = ref(null);   // terhubung ke <canvas ref="kanvas">
let grafik = null;

// Gambar grafik setelah <canvas> benar-benar tampil
onMounted(() => {
    grafik = new Chart(kanvas.value, {
        type: 'bar',   // ganti 'line' untuk grafik garis
        data: {
            labels: [...props.label],
            datasets: [
                {
                    label: props.judul,
                    data: [...props.jumlah],
                    backgroundColor: '#3b82f6',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },   // angka bulat
            },
        },
    });
});

// Hapus grafik saat halaman ditinggalkan
onBeforeUnmount(() => {
    if (grafik) {
        grafik.destroy();
    }
});
</script>

<template>
    <div class="h-64">
        <canvas ref="kanvas"></canvas>
    </div>
</template>