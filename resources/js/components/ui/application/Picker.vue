<template>
<div class="application-picker" v-if="total > 0">
  <list class="mt-8x">
    <list-header class="is-narrow">
      <list-item :class="'span-2 start-3 list-item-header line-after'">{{ isSearch ? 'Gefundene Anmeldungen' : 'Passende Anmeldungen' }}</list-item>
      <list-item :class="'span-1 list-item-header line-after'">Personen</list-item>
      <list-item :class="'span-1 list-item-header line-after'">Zimmer</list-item>
      <list-item :class="'span-1 list-item-header line-after'">Max. Miete</list-item>
      <list-item :class="'span-1 list-item-header line-after'">Bezug ab</list-item>
      <list-item :class="'span-1 list-item-header line-after'">{{ isSearch ? 'Eingang' : 'Passt zu' }}</list-item>
      <list-item :class="'span-1 list-item-header flex justify-center'">Wählen</list-item>
    </list-header>
    <div
      v-for="(d, index) in data"
      :key="d.uuid"
      :class="['list-row is-narrow', isPicked(d) ? 'is-marked' : '']"
      @click="pick(d)">
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 start-3 list-item line-after']">
        <span>
          {{ d.name }}<template v-if="d.co_name"> / {{ d.co_name }}</template>
          <em class="application-offered" v-if="d.offers_count">{{ d.offers_count == 1 ? '1 Angebot' : `${d.offers_count} Angebote` }}</em>
        </span>
      </list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.total_persons }}</span></list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.rooms || '–' }}</span></list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.max_gross_rent_label }}</span></list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.earliest_move_in_label }}</span></list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
        <span>{{ isSearch ? d.submitted_on : d.fitting.join(', ') }}</span>
      </list-item>
      <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item-action']">
        <icon-checkmark v-if="isPicked(d)" class="text-primary" />
        <icon-plus v-else class="icon" />
      </list-item>
    </div>
    <list-row class="no-hover is-narrow" v-if="!data.length">
      <list-item class="span-8 start-3 list-item is-first">
        <span>{{ isSearch ? 'Keine Anmeldung gefunden.' : 'Keine Anmeldung passt zu den gewählten Objekten.' }}</span>
      </list-item>
    </list-row>
    <list-row class="no-hover is-narrow mt-5x">
      <list-item class="span-6 start-3 list-item is-first line-after">
        <input type="text" v-model="searchTerm" placeholder="Andere Anmeldung suchen: Vorname, Name, E-Mail, Telefon" @keydown.enter.prevent="search()">
      </list-item>
      <list-item class="span-2 list-item is-first">
        <a href="" @click.prevent="isSearch ? reset() : search()">{{ isSearch ? 'Passende zeigen' : 'Suchen' }}</a>
      </list-item>
    </list-row>
  </list>
</div>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import http from '@/lib/http';
import IconPlus from "@/components/ui/icons/Plus.vue";
import IconCheckmark from "@/components/ui/icons/Checkmark.vue";
import List from "@/components/ui/layout/List.vue";
import ListHeader from "@/components/ui/layout/ListHeader.vue";
import ListRow from "@/components/ui/layout/ListRow.vue";
import ListItem from "@/components/ui/layout/ListItem.vue";

/**
 * Pick recipients of an offer from the estate's sign-ups: the ones that fit
 * the offer's apartments, or any found by a search. Emits the picked one.
 */
const props = defineProps({
  // Uuids of the offer's apartments
  items: { type: Array, required: true },
  // Uuids of the sign-ups already among the recipients
  picked: { type: Array, default: () => [] },
});

const emit = defineEmits(['pick']);

const data = ref([]);
const total = ref(0);
const searchTerm = ref('');
const isSearch = ref(false);

onMounted(() => matching());

function matching() {
  http.post('/api/applications/matching', { items: props.items }).then(response => {
    data.value = response.data.data;
    total.value = response.data.meta.total;
    isSearch.value = false;
  });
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
  matching();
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
