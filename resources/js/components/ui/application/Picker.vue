<template>
<div class="application-picker" v-if="total > 0">
  <nav class="page-menu page-menu__collection application-picker__open">
    <ul>
      <li class="start-3">
        <a href="" @click.prevent="open()">
          <icon-plus />
          <span>Aus Anmeldungen wählen ({{ matches.length }})</span>
        </a>
      </li>
    </ul>
  </nav>
  <dialog-wrapper ref="dialog" class="is-selector" @show="onShow()">
    <nav class="selector application-picker__selector">
      <div>
        <div class="application-picker__search">
          <input
            type="text"
            class="search"
            ref="searchInput"
            v-model="searchTerm"
            aria-label="Andere Anmeldung suchen"
            placeholder="Suche nach Vorname, Name, E-Mail, Telefon"
            @keydown.enter.prevent="search()">
          <a href="" aria-label="Suchen" @click.prevent="search()">
            <icon-magnifier />
          </a>
        </div>
        <div class="application-picker__list">
          <div class="grid-cols-12 application-picker__header">
            <h2 class="span-3">{{ isSearch ? 'Gefundene Anmeldungen' : 'Passende Anmeldungen' }}</h2>
            <h2 class="span-1">Pers.</h2>
            <h2 class="span-2">Zimmer</h2>
            <h2 class="span-2">Max. Miete</h2>
            <h2 class="span-2">Bezug ab</h2>
            <h2 class="span-2">{{ isSearch ? 'Eingang' : 'Passt zu' }}</h2>
          </div>
          <div class="application-picker__rows" v-if="data.length">
            <div
              v-for="d in data"
              :key="d.uuid"
              :class="['grid-cols-12 application-picker__row', isPicked(d) ? 'is-picked' : '']"
              @click="pick(d)">
              <div class="span-3 application-picker__name">
                <icon-radio :active="isPicked(d)" />
                <span>{{ d.name }}<template v-if="d.co_name"> / {{ d.co_name }}</template></span>
              </div>
              <div class="span-1">{{ d.total_persons }}</div>
              <div class="span-2">{{ d.rooms || '–' }}</div>
              <div class="span-2">{{ d.max_gross_rent_label }}</div>
              <div class="span-2">{{ d.earliest_move_in_label }}</div>
              <div class="span-2">{{ isSearch ? d.submitted_on : d.fitting.join(', ') }}</div>
            </div>
          </div>
          <p class="application-picker__empty" v-else>
            {{ isSearch ? 'Keine Anmeldung gefunden.' : 'Keine Anmeldung passt zu den gewählten Objekten. Suchen Sie nach einer anderen.' }}
          </p>
        </div>
      </div>
      <a href="javascript:;" class="btn-primary is-filter is-active" @click.prevent="close()">Fertig</a>
      <a href="javascript:;" class="btn-secondary is-outline" @click.prevent="isSearch ? reset() : search()">{{ isSearch ? 'Passende zeigen' : 'Suchen' }}</a>
    </nav>
  </dialog-wrapper>
</div>
</template>
<script setup>
import { ref, nextTick, onMounted } from 'vue';
import http from '@/lib/http';
import IconPlus from "@/components/ui/icons/Plus.vue";
import IconRadio from "@/components/ui/icons/Radio.vue";
import IconMagnifier from "@/components/ui/icons/Magnifier.vue";
import DialogWrapper from "@/components/ui/misc/Dialog.vue";

/**
 * Pick recipients of an offer from the estate's sign-ups, in a panel like
 * the filter's under the header (content width):
 * the ones that fit the offer's apartments, or any found by a search.
 * Emits the picked one; the dialog stays open for more.
 */
const props = defineProps({
  // Uuids of the offer's apartments
  items: { type: Array, required: true },
  // Uuids of the sign-ups already among the recipients
  picked: { type: Array, default: () => [] },
});

const emit = defineEmits(['pick']);

const matches = ref([]);
const data = ref([]);
const total = ref(0);
const searchTerm = ref('');
const searchInput = ref(null);
const isSearch = ref(false);
const dialog = ref(null);

onMounted(() => {
  http.post('/api/applications/matching', { items: props.items }).then(response => {
    matches.value = response.data.data;
    data.value = matches.value;
    total.value = response.data.meta.total;
  });
});

function open() {
  dialog.value.show();
}

function close() {
  dialog.value.hide();
}

// No matches: straight to the search
function onShow() {
  if (!matches.value.length) {
    nextTick(() => searchInput.value?.focus());
  }
}

function search() {
  const term = searchTerm.value.trim();
  if (term === '') {
    return;
  }
  http.get(`/api/applications/${encodeURIComponent(term)}`).then(response => {
    data.value = response.data.data;
    isSearch.value = true;
  });
}

function reset() {
  searchTerm.value = '';
  data.value = matches.value;
  isSearch.value = false;
}

function isPicked(d) {
  return props.picked.includes(d.uuid);
}

function pick(d) {
  if (!isPicked(d)) {
    emit('pick', d);
  }
}
</script>
