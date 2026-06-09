import { ref } from 'vue';

const isModalOpen = ref(false);

export function usePanduan() {
    return {
        isModalOpen,
        openModal: () => {
            isModalOpen.value = true;
        },
        closeModal: () => {
            isModalOpen.value = false;
        },
    };
}
