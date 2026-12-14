<template>
<div class="application-picker" v-if="total > 0">
  <div class="flex justify-center mt-8x">
    <a href="" class="application-picker__open" @click.prevent="open()">
      <icon-plus class="icon" />
      <span>Aus Anmeldungen wählen ({{ matches.length == 1 ? '1 passende' : `${matches.length} passende` }})</span>
    </a>
  </div>
  <dialog-wrapper ref="dialog" class="is-page" :close-on-backdrop="false" @show="onShow()">
    <div class="mb-15x">
      <nav class="page-menu">
        <ul>
          <li>
            <a href="" @click.prevent="close()">
              <icon-arrow-left :size="'md'" />
              <span>Zurück</span>
            </a>
          </li>
        </ul>
      </nav>
    </div>
    <h2 class="application-picker__title">
      {{ isSearch ? 'Gefundene Anmeldungen' : 'Passende Anmeldungen' }}&nbsp;&nbsp;<em>{{ data.length }} von {{ total }}</em>
    </h2>
    <list>
      <list-header class="is-narrow">
        <list-item :class="'span-8 list-item-header'">Andere Anmeldung suchen</list-item>
      </list-header>
      <list-row class="no-hover is-narrow">
        <list-item class="span-8 list-item is-first">
          <input
            type="text"
            ref="searchInput"
            v-model="searchTerm"
            aria-label="Andere Anmeldung suchen"
            placeholder="Vorname, Name, E-Mail, Telefon"
            @keydown.enter.prevent="search()">
        </list-item>
        <list-item class="span-1 application-picker__search-action">
          <a href="" @click.prevent="reset()" title="Passende zeigen" v-if="isSearch">
            <icon-cross />
          </a>
          <a href="" @click.prevent="search()" title="Suchen" v-else>
            <icon-magnifier />
          </a>
        </list-item>
      </list-row>
    </list>
    <list class="mt-12x" v-if="data.length">
      <list-header class="is-narrow">
        <list-item :class="'span-4 list-item-header line-after'">Name</list-item>
        <list-item :class="'span-1 list-item-header line-after'">Personen</list-item>
        <list-item :class="'span-1 list-item-header line-after'">Zimmer</list-item>
        <list-item :class="'span-2 list-item-header line-after'">Max. Miete</list-item>
        <list-item :class="'span-1 list-item-header line-after'">Bezug ab</list-item>
        <list-item :class="'span-2 list-item-header line-after'">{{ isSearch ? 'Eingang' : 'Passt zu' }}</list-item>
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
        <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']"><span>{{ d.earliest_move_in_label }}</span></list-item>
        <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']">
          <span>{{ isSearch ? d.submitted_on : d.fitting.join(', ') }}</span>
        </list-item>
        <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item-action']">
          <icon-checkmark v-if="isPicked(d)" />
          <icon-plus v-else class="icon" />
        </list-item>
      </div>
    </list>
    <list-empty v-else>
      {{ isSearch ? 'Keine Anmeldung gefunden.' : 'Keine Anmeldung passt zu den gewählten Objekten. Suchen Sie nach einer anderen.' }}
    </list-empty>
  </dialog-wrapper>
</div>
</template>
<script setup>
import { ref, nextTick, onMounted } from 'vue';
import http from '@/lib/http';
import IconPlus from "@/components/ui/icons/Plus.vue";
import IconCheckmark from "@/components/ui/icons/Checkmark.vue";
import IconCross from "@/components/ui/icons/Cross.vue";
import IconMagnifier from "@/components/ui/icons/Magnifier.vue";
import IconArrowLeft from "@/components/ui/icons/ArrowLeft.vue";
import List from "@/components/ui/layout/List.vue";
import ListHeader from "@/components/ui/layout/ListHeader.vue";
import ListItem from "@/components/ui/layout/ListItem.vue";
import ListRow from "@/components/ui/layout/ListRow.vue";
import ListEmpty from "@/components/ui/layout/ListEmpty.vue";
import DialogWrapper from "@/components/ui/misc/Dialog.vue";

/**
 * Pick recipients of an offer from the estate's sign-ups, in a page-like dialog:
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
