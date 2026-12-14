<template>
<div class="application-picker" v-if="total > 0">
  <div class="flex justify-center mt-8x">
    <a href="" class="application-picker__open" @click.prevent="open()">
      <icon-plus class="icon" />
      <span>Aus Anmeldungen wählen ({{ matches.length == 1 ? '1 passende' : `${matches.length} passende` }})</span>
    </a>
  </div>
  <div class="dialog application-picker__overlay" v-if="isOpen" @click="close()">
    <div class="application-picker__panel" @click.stop>
      <div class="application-picker__head">
        <h2>{{ isSearch ? 'Gefundene Anmeldungen' : 'Passende Anmeldungen' }}</h2>
        <a href="" @click.prevent="close()" title="Schliessen"><icon-cross /></a>
      </div>
      <div class="application-picker__search grid-cols-12">
        <div class="span-9">
          <input type="text" ref="searchInput" v-model="searchTerm" placeholder="Andere Anmeldung suchen: Vorname, Name, E-Mail, Telefon" @keydown.enter.prevent="search()">
        </div>
        <div class="span-3">
          <a href="" class="btn-secondary is-outline" @click.prevent="isSearch ? reset() : search()">{{ isSearch ? 'Passende zeigen' : 'Suchen' }}</a>
        </div>
      </div>
      <div class="application-picker__body">
        <list v-if="data.length">
          <list-header class="is-narrow">
            <list-item :class="'span-4 list-item-header line-after'">Name</list-item>
            <list-item :class="'span-1 list-item-header line-after'">Pers.</list-item>
            <list-item :class="'span-1 list-item-header line-after'">Zimmer</list-item>
            <list-item :class="'span-2 list-item-header line-after'">Max. Miete</list-item>
            <list-item :class="'span-2 list-item-header line-after'">Bezug ab</list-item>
            <list-item :class="'span-1 list-item-header line-after'">{{ isSearch ? 'Eingang' : 'Passt zu' }}</list-item>
            <list-item :class="'span-1 list-item-header flex justify-center'">Wählen</list-item>
          </list-header>
          <div
            v-for="(d, index) in data"
            :key="d.uuid"
            :class="['list-row is-narrow', isPicked(d) ? 'is-marked' : '']"
            @click="pick(d)">
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-4 list-item line-after']">
              <span>
                {{ d.name }}<template v-if="d.co_name"> / {{ d.co_name }}</template>
                <em class="application-offered" v-if="d.offers_count">{{ d.offers_count == 1 ? '1 Angebot' : `${d.offers_count} Angebote` }}</em>
              </span>
            </list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.total_persons }}</span></list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.rooms || '–' }}</span></list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']"><span>{{ d.max_gross_rent_label }}</span></list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']"><span>{{ d.earliest_move_in_label }}</span></list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
              <span>{{ isSearch ? d.submitted_on : d.fitting.join(', ') }}</span>
            </list-item>
            <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item-action']">
              <icon-checkmark v-if="isPicked(d)" />
              <icon-plus v-else class="icon" />
            </list-item>
          </div>
        </list>
        <p class="application-picker__empty" v-else>
          {{ isSearch ? 'Keine Anmeldung gefunden.' : 'Keine Anmeldung passt zu den gewählten Objekten. Suchen Sie nach einer anderen.' }}
        </p>
      </div>
      <div class="application-picker__foot">
        <a href="" class="btn-primary" @click.prevent="close()">Fertig</a>
      </div>
    </div>
  </div>
</div>
</template>
<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount } from 'vue';
import http from '@/lib/http';
import IconPlus from "@/components/ui/icons/Plus.vue";
import IconCross from "@/components/ui/icons/Cross.vue";
import IconCheckmark from "@/components/ui/icons/Checkmark.vue";
import List from "@/components/ui/layout/List.vue";
import ListHeader from "@/components/ui/layout/ListHeader.vue";
import ListItem from "@/components/ui/layout/ListItem.vue";

/**
 * Pick recipients of an offer from the estate's sign-ups, in an overlay:
 * the ones that fit the offer's apartments, or any found by a search.
 * Emits the picked one; the overlay stays open for more.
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
const isOpen = ref(false);

onMounted(() => {
  http.post('/api/applications/matching', { items: props.items }).then(response => {
    matches.value = response.data.data;
    data.value = matches.value;
    total.value = response.data.meta.total;
  });
  document.addEventListener('keydown', onEscape);
});

onBeforeUnmount(() => document.removeEventListener('keydown', onEscape));

function onEscape(e) {
  if (isOpen.value && e.key === 'Escape') {
    close();
  }
}

function open() {
  isOpen.value = true;
  // No matches: straight to the search
  if (!matches.value.length) {
    nextTick(() => searchInput.value?.focus());
  }
}

function close() {
  isOpen.value = false;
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
