<script setup>
import {Link, usePage} from '@inertiajs/vue3'
// Import FilePond
import vueFilePond from 'vue-filepond';

// Import plugins
import FilePondPluginImagePreview from 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview';
import FilePondPluginImageTransform from 'filepond-plugin-image-transform';
import FilePondPluginImageResize from 'filepond-plugin-image-resize';
import FilePondPluginImageExifOrientation from 'filepond-plugin-image-exif-orientation';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type/dist/filepond-plugin-file-validate-type';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';

// Import styles
import 'filepond/dist/filepond.min.css';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css';
import PrimaryButton from "@/Components/PrimaryButton.vue";
import {ref} from "vue";

const page = usePage();

// Create FilePond component
const FilePond = vueFilePond(
    FilePondPluginImagePreview,
    FilePondPluginImageTransform,
    FilePondPluginImageResize,
    FilePondPluginImageExifOrientation,
    FilePondPluginFileValidateType,
    FilePondPluginFileValidateSize,
);

const photosWithoutLocation = ref(0);

const countMissingLocation = response => {
    if (JSON.parse(response).has_location === false) {
        photosWithoutLocation.value++;
    }

    return response;
};

const uploadErrorMessage = response => {
    try {
        return JSON.parse(response).errors.photo[0];
    } catch {
        return 'Error during upload';
    }
};

const server = {
    url: '.', // current host
    process: {
        url: '/upload',
        method: 'POST',
        withCredentials: false,
        headers: {
            'X-CSRF-TOKEN': page.props.csrf_token,
            'Accept': 'application/json',
        },
        timeout: 120000, // 2 minutes
        onload: countMissingLocation,
        onerror: uploadErrorMessage,
        ondata: null,
    },
    fetch: null,
    revert: null,
};

const acceptedFileTypes = [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/webp',
    '.heic',
    '.heif',
];

const customFileValidation = (source, type) => new Promise((resolve, reject) => {
    if (type) {
        return resolve(type);
    }

    // Unrecognized mime type, looking for a file extension
    const uploadedFileExtension = source.name.split('.').pop()?.toLowerCase();

    // Checking if the file extension is accepted
    const isAllowed = acceptedFileTypes.find(fileType => fileType.split('.').pop() === uploadedFileExtension) !== undefined;

    if (isAllowed) {
        // Resolve with our "false" mime type
        resolve('.' + uploadedFileExtension);
    } else {
        // Even the extension is not accepted, reject
        reject('.' + uploadedFileExtension);
    }
});

const isIdle = ref(true);
const uploadProgress = ref(0);
const pond = ref(null);

const updateProgress = () => {
    const files = pond.value.getFiles();

    // https://pqina.nl/filepond/docs/api/exports/#filestatus
    const finishedFiles = files.filter(file => [5, 6, 8].includes(file.status)); // PROCESSING_COMPLETE, PROCESSING_ERROR, LOAD_ERROR

    uploadProgress.value = files.length
        ? (finishedFiles.length / files.length) * 100
        : 0;
}

// Stupid solution, but it works for now
// The Vue filepond does not currently expose the status property
// https://github.com/pqina/vue-filepond/issues/139
setInterval(() => {
    if (pond.value) {
        isIdle.value = [0, 1, 4].includes(pond.value._pond?.status); // EMPTY, IDLE, READY
    }
}, 1000);

</script>

<template>
    <div>
        <div
            class="p-6 lg:p-8 bg-white dark:bg-gray-800 dark:bg-gradient-to-bl dark:from-gray-700/50 dark:via-transparent border-b border-gray-200 dark:border-gray-700">
            <h1 class="text-2xl font-medium text-gray-900 dark:text-white flex flex-row justify-between">
                <span>Drag and drop your photos here</span>
                <span v-if="uploadProgress > 0">{{ uploadProgress.toFixed() }}%</span>
            </h1>

            <h2 class="mt-2 text-sm text-gray-700 dark:text-gray-200">
                <a href="https://docs.litterapp.net/en/20_Taking-Pictures/" target="_blank">
                    <i class="fas fa-lightbulb mr-2"></i>
                    <span class="underline">Tips for taking and uploading photos</span>
                </a>
            </h2>

            <div class="mt-6 text-gray-500 dark:text-gray-400">
                <div class="mt-2">
                    <div v-if="uploadProgress > 0"
                        class="mb-4 flex justify-center">
                        <Link
                            :href="route('my-photos')">
                            <PrimaryButton :disabled="uploadProgress < 100 && ! isIdle">Go to My Photos</PrimaryButton>
                        </Link>
                    </div>
                    <div v-if="photosWithoutLocation > 0"
                        role="status"
                        class="mb-4 rounded-md bg-yellow-100 p-4 text-sm text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                        <p class="font-semibold">
                            {{ photosWithoutLocation === 1 ? '1 photo has no location' : `${photosWithoutLocation} photos have no location` }}
                        </p>
                        <p class="mt-1">
                            Check that location is turned on in your camera app. If it is, your phone may have removed it: Android does this when you choose photos in a browser.
                            To keep the location, copy the original photos to a computer with a USB cable and upload them from there.
                        </p>
                    </div>
                    <file-pond
                        name="photo"
                        ref="pond"
                        allow-multiple="true"
                        allow-revert="false"
                        :accepted-file-types="acceptedFileTypes"
                        :file-validate-type-detect-type="customFileValidation"
                        file-validate-type-label-expected-types="Use a JPG, PNG or WebP photo"
                        :label-file-processing-error="error => error.body"
                        max-file-size="20MB"
                        image-transform-output-strip-image-head="false"
                        image-transform-output-quality="75"
                        image-resize-target-width="1024"
                        image-resize-target-height="1024"
                        image-resize-mode="contain"
                        image-resize-upscale="false"
                        :server="server"
                        @processfile="updateProgress"
                        @error="updateProgress"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
