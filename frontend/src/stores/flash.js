import { ref } from 'vue';
import { defineStore } from 'pinia';

/** The blue message at the top of the page after something was saved. */
export const useFlashStore = defineStore('flash', () => {
  const message = ref(null);
  let waitsForNextPage = false;

  /** Shows the message on the page that is opened next, and only there. */
  function showOnNextPage(title, text = '') {
    message.value = { title, text };
    waitsForNextPage = true;
  }

  function show(title, text = '') {
    message.value = { title, text };
    waitsForNextPage = false;
  }

  /** Before a new step on the same page, so that an old message does not stay. */
  function clear() {
    message.value = null;
    waitsForNextPage = false;
  }

  /** Called by the router after each page change. */
  function pageChanged() {
    if (!waitsForNextPage) message.value = null;
    waitsForNextPage = false;
  }

  return { message, show, showOnNextPage, clear, pageChanged };
});
