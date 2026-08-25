// Runs face detection entirely in the browser (MediaPipe, self-hosted WASM
// + model under public/vendor/mediapipe) so contestant photo crops can
// center on the face instead of the geometric middle of the frame — the
// problem being that a half-body photo center-crops to the torso, not
// the face.
//
// The MediaPipe JS wrapper (~150KB) is dynamically imported inside
// getDetector() rather than statically at the top of this file — this is
// only used occasionally (admin sets/changes a photo), so it shouldn't
// bloat the initial bundle for every admin dashboard page load.
let detectorPromise = null;

function getDetector() {
    if (!detectorPromise) {
        detectorPromise = import('@mediapipe/tasks-vision').then(({ FaceDetector, FilesetResolver }) =>
            FilesetResolver.forVisionTasks('/vendor/mediapipe/wasm').then((vision) =>
                FaceDetector.createFromOptions(vision, {
                    baseOptions: {
                        modelAssetPath: '/vendor/mediapipe/models/blaze_face_short_range.tflite',
                        delegate: 'CPU',
                    },
                    runningMode: 'IMAGE',
                })
            )
        );
    }
    return detectorPromise;
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error('Image failed to load'));
        img.src = url;
    });
}

function clampPercent(value) {
    return Math.min(100, Math.max(0, value));
}

/**
 * @param {string} imageUrl - the already-normalized, directly-loadable image URL.
 * @returns {Promise<{x: number, y: number} | null>} focal point as a
 *   percentage of the image's width/height, or null if no face was found
 *   (or detection failed for any reason — caller should fall back to a
 *   default crop, never block on this).
 */
export async function detectFaceFocalPoint(imageUrl) {
    if (!imageUrl) return null;

    try {
        const [detector, image] = await Promise.all([getDetector(), loadImage(imageUrl)]);
        const result = detector.detect(image);
        const detection = result.detections?.[0];

        if (!detection?.boundingBox) return null;

        const { originX, originY, width, height } = detection.boundingBox;

        return {
            x: clampPercent(((originX + width / 2) / image.naturalWidth) * 100),
            y: clampPercent(((originY + height / 2) / image.naturalHeight) * 100),
        };
    } catch (error) {
        console.warn('Face detection unavailable, using default crop:', error);
        return null;
    }
}
