<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
    currentPath: { type: String, default: '' },
    parentPath: { type: String, default: '' },
    breadcrumbs: { type: Array, default: () => [] },
    directories: { type: Array, default: () => [] },
    files: { type: Array, default: () => [] },
    actions: { type: Object, required: true },
    maxUploadSize: { type: String, required: true },
})

const page = usePage()
const folderName = ref('')
const dragging = ref(false)
const uploadForm = useForm({ path: props.currentPath, files: [] })
const folderForm = useForm({ path: props.currentPath, name: '' })
const uploadProgress = computed(() => uploadForm.progress?.percentage ?? 0)
const message = computed(() => page.props.flash?.success)
const errorMessage = computed(() => {
    const pageError = Object.values(page.props.errors ?? {}).flat()[0]
    return pageError || uploadForm.errors.files || folderForm.errors.name
})

watch(() => props.currentPath, (path) => {
    uploadForm.path = path
    folderForm.path = path
})

function chooseFiles(files) {
    uploadForm.files = Array.from(files ?? [])
    if (uploadForm.files.length) uploadForm.post(props.actions.upload, { forceFormData: true })
}

function dropFiles(event) {
    dragging.value = false
    chooseFiles(event.dataTransfer.files)
}

function createFolder() {
    folderForm.name = folderName.value
    folderForm.post(props.actions.createDirectory, {
        onSuccess: () => {
            folderName.value = ''
            folderForm.reset('name')
        },
    })
}

function removeFile(file) {
    if (window.confirm(`Weet je zeker dat je "${file.name}" wilt verwijderen?`)) {
        router.delete(file.deleteUrl)
    }
}

function removeFolder(directory) {
    if (window.confirm(`Weet je zeker dat je de lege map "${directory.name}" wilt verwijderen?`)) {
        router.delete(directory.deleteUrl, { data: { confirmed: true } })
    }
}

function readableSize(bytes) {
    if (bytes < 1024) return `${bytes} bytes`
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}
</script>

<template>
    <main class="mx-auto max-w-5xl space-y-6 p-6 text-slate-800">
        <header>
            <h1 class="text-3xl font-bold">Mijn bestanden</h1>
            <nav aria-label="Kruimelpad" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                <template v-for="(crumb, index) in breadcrumbs" :key="crumb.path">
                    <span v-if="index" aria-hidden="true">/</span>
                    <Link :href="crumb.url" class="text-blue-700 underline">{{ crumb.name }}</Link>
                </template>
            </nav>
        </header>

        <p v-if="message" role="status" class="rounded bg-green-50 p-3 text-green-800">{{ message }}</p>
        <div v-if="errorMessage"
             role="alert" class="rounded bg-red-50 p-3 text-red-800">
            {{ errorMessage }}
        </div>

        <Link v-if="currentPath" :href="breadcrumbs.length > 1 ? breadcrumbs[breadcrumbs.length - 2].url : breadcrumbs[0].url"
              class="inline-flex rounded border px-4 py-2 font-semibold hover:bg-slate-50">
            ← Terug
        </Link>

        <section
            class="rounded-xl border-2 border-dashed p-8 text-center transition"
            :class="dragging ? 'border-blue-600 bg-blue-50' : 'border-slate-300 bg-white'"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="dropFiles"
        >
            <p class="mb-4 text-lg font-semibold">Sleep bestanden hierheen of kies ze op uw apparaat</p>
            <label class="inline-flex cursor-pointer rounded-lg bg-blue-700 px-6 py-4 text-lg font-bold text-white hover:bg-blue-800">
                Bestanden kiezen
                <input class="sr-only" type="file" multiple @change="chooseFiles($event.target.files); $event.target.value = ''">
            </label>
            <p v-if="uploadForm.processing" class="mt-4" aria-live="polite">
                Bezig met uploaden: {{ uploadProgress }}%
                <progress class="mt-2 block w-full" :value="uploadProgress" max="100">{{ uploadProgress }}%</progress>
            </p>
            <p v-if="uploadForm.errors.files" class="mt-2 text-red-700">{{ uploadForm.errors.files }}</p>
        </section>

        <form class="flex flex-wrap gap-3" @submit.prevent="createFolder">
            <label class="sr-only" for="folder-name">Naam van de nieuwe map</label>
            <input id="folder-name" v-model="folderName" class="min-w-60 rounded border px-3 py-2"
                   placeholder="Naam van de nieuwe map" maxlength="240" required>
            <button class="rounded bg-slate-700 px-5 py-2 font-semibold text-white hover:bg-slate-800"
                    :disabled="folderForm.processing">Nieuwe map</button>
        </form>

        <section class="overflow-hidden rounded-lg border bg-white">
            <h2 class="border-b bg-slate-50 px-4 py-3 text-lg font-semibold">In deze map</h2>
            <p v-if="!directories.length && !files.length" class="p-6 text-slate-600">Deze map is nog leeg.</p>
            <ul>
                <li v-for="directory in directories" :key="directory.path"
                    class="flex items-center justify-between gap-4 border-b px-4 py-3 last:border-0">
                    <Link :href="directory.url" class="flex min-w-0 items-center gap-3 text-blue-800 hover:underline">
                        <span aria-hidden="true" class="text-2xl">📁</span>
                        <span class="truncate font-semibold">{{ directory.name }}</span>
                    </Link>
                    <button class="shrink-0 rounded px-3 py-2 text-red-700 hover:bg-red-50"
                            @click="removeFolder(directory)">Verwijderen</button>
                </li>
                <li v-for="file in files" :key="file.path"
                    class="flex items-center justify-between gap-4 border-b px-4 py-3 last:border-0">
                    <a :href="file.downloadUrl" class="flex min-w-0 items-center gap-3 text-blue-800 hover:underline">
                        <span aria-hidden="true" class="text-2xl">📄</span>
                        <span class="truncate font-semibold">{{ file.name }}</span>
                    </a>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="hidden text-sm text-slate-600 sm:inline">{{ readableSize(file.size) }}</span>
                        <button class="rounded px-3 py-2 text-red-700 hover:bg-red-50"
                                @click="removeFile(file)">Verwijderen</button>
                    </div>
                </li>
            </ul>
        </section>

        <footer class="border-t pt-4 text-sm text-slate-600">
            Maximale uploadgrootte: {{ maxUploadSize }} per bestand.
        </footer>
    </main>
</template>
