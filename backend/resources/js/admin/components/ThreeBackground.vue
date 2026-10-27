<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import * as THREE from 'three';
import { useThemeStore } from '../stores/theme';

const props = defineProps({
    particles: { type: Number, default: 700 },
    globe: { type: Boolean, default: true },
    speed: { type: Number, default: 0.0016 },
});

const theme = useThemeStore();
const host = ref(null);

let renderer = null;
let scene = null;
let camera = null;
let frame = null;
let globe = null;
let particles = null;
let resizeObserver = null;

function palette() {
    return theme.dark
        ? { point: 0x5aa6ef, glow: 0xf06292, line: 0x2f5f92 }
        : { point: 0x3b93e6, glow: 0xe91e63, line: 0x8db9e8 };
}

function build() {
    const element = host.value;
    if (!element) return;

    const width = element.clientWidth || 600;
    const height = element.clientHeight || 400;

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(55, width / height, 0.1, 100);
    camera.position.z = 14;

    renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(width, height);
    element.appendChild(renderer.domElement);

    const colors = palette();

    // Star / note dust field
    const count = props.particles;
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 44;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 26;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 24;
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const material = new THREE.PointsMaterial({
        size: 0.075,
        color: colors.point,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
    });
    particles = new THREE.Points(geometry, material);
    scene.add(particles);

    if (props.globe) {
        const sphere = new THREE.SphereGeometry(5.4, 26, 20);
        const wire = new THREE.WireframeGeometry(sphere);
        globe = new THREE.LineSegments(
            wire,
            new THREE.LineBasicMaterial({ color: colors.line, transparent: true, opacity: 0.32 })
        );
        globe.rotation.z = 0.35;
        scene.add(globe);

        const glow = new THREE.Mesh(
            new THREE.SphereGeometry(5.15, 32, 24),
            new THREE.MeshBasicMaterial({ color: colors.glow, transparent: true, opacity: 0.06 })
        );
        globe.add(glow);
    }

    animate();
}

function animate() {
    frame = requestAnimationFrame(animate);
    if (particles) {
        particles.rotation.y += props.speed * 0.55;
        particles.rotation.x += props.speed * 0.12;
    }
    if (globe) {
        globe.rotation.y += props.speed;
    }
    renderer?.render(scene, camera);
}

function resize() {
    const element = host.value;
    if (!element || !renderer || !camera) return;
    const width = element.clientWidth || 600;
    const height = element.clientHeight || 400;
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height);
}

function teardown() {
    cancelAnimationFrame(frame);
    resizeObserver?.disconnect();

    if (scene) {
        scene.traverse((object) => {
            object.geometry?.dispose?.();
            if (object.material) {
                if (Array.isArray(object.material)) object.material.forEach((m) => m.dispose());
                else object.material.dispose?.();
            }
        });
    }

    renderer?.domElement?.remove();
    renderer?.dispose?.();

    renderer = null;
    scene = null;
    camera = null;
    globe = null;
    particles = null;
}

function rebuild() {
    teardown();
    build();
}

onMounted(() => {
    build();
    resizeObserver = new ResizeObserver(resize);
    if (host.value) resizeObserver.observe(host.value);
});

onBeforeUnmount(teardown);

watch(() => theme.dark, rebuild);
</script>

<template>
    <div ref="host" class="three-layer" aria-hidden="true" />
</template>
