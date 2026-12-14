<template>
  <div>
    <site-header
      :view="'applications'">
      <nav class="selector" v-if="store.ui.hasSearch">
        <div>
          <div class="grid-cols-12">
            <div class="span-6">
              <h2>Anmeldungen-Suche</h2>
              <input type="text" class="search" v-model="searchTerm" placeholder="Suche nach Vorname, Name, E-Mail, Telefon">
            </div>
          </div>
        </div>
        <a href="javascript:;" class="btn-primary is-filter" @click.prevent="fetch()">Suchen</a>
        <a href="javascript:;" class="btn-secondary is-outline" @click.prevent="resetSearch()">Zurücksetzen</a>
      </nav>
    </site-header>
    <site-main v-if="isFetched">
      <list class="mt-12x" v-if="sortedData.length">
        <list-header>
          <list-item :class="'span-1 list-item-header line-after'">
            Eingang
            <a href="" @click.prevent="sort('submitted_at')">
              <icon-sort />
            </a>
          </list-item>
          <list-item :class="'span-2 list-item-header line-after'">
            Vorname, Name
            <a href="" @click.prevent="sort('last_name')">
              <icon-sort />
            </a>
          </list-item>
          <list-item :class="'span-2 list-item-header line-after'">
            E-Mail
            <a href="" @click.prevent="sort('email')">
              <icon-sort />
            </a>
          </list-item>
          <list-item :class="'span-2 list-item-header line-after'">
            Telefon
          </list-item>
          <list-item :class="'span-1 list-item-header line-after'">
            Personen
            <a href="" @click.prevent="sort('total_persons')">
              <icon-sort />
            </a>
          </list-item>
          <list-item :class="'span-1 list-item-header line-after'">
            Zimmer
          </list-item>
          <list-item :class="'span-1 list-item-header line-after'">
            Max. Miete
            <a href="" @click.prevent="sort('max_gross_rent')">
              <icon-sort />
            </a>
          </list-item>
          <list-item :class="'span-2 list-item-header'">
            Bezug ab
            <a href="" @click.prevent="sort('earliest_move_in')">
              <icon-sort />
            </a>
          </list-item>
        </list-header>
        <div
          v-for="(d, index) in sortedData"
          class="list-row no-hover"
          :data-uuid="d.uuid"
          :key="d.uuid">
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.submitted_on }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']">
            <router-link :to="show(d)">
              <span>
                {{ d.name }}<template v-if="d.co_name"> / {{ d.co_name }}</template>
                <em class="application-offered" v-if="d.offers_count">{{ d.offers_count == 1 ? '1 Angebot' : `${d.offers_count} Angebote` }}</em>
              </span>
            </router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.email }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.phone }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.total_persons }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.rooms || '–' }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-1 list-item line-after']">
            <router-link :to="show(d)"><span>{{ d.max_gross_rent_label }}</span></router-link>
          </list-item>
          <list-item :class="[index == 0 ? 'is-first' : '', 'span-2 list-item']">
            <router-link :to="show(d)"><span>{{ d.earliest_move_in_label }}</span></router-link>
          </list-item>
        </div>
      </list>
      <list-empty class="mt-12x text-md" v-else>
        {{ searchTerm ? messages.emptySearch : messages.emptyData }}
      </list-empty>
    </site-main>
  </div>
</template>
<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import NProgress from 'nprogress';
import http from '@/lib/http';
import { store } from '@/store';
import { useSort } from '@/composables/useSort';
import IconSort from "@/components/ui/icons/Sort.vue";
import SiteHeader from '@/views/backend/layout/Header.vue';
import SiteMain from '@/views/backend/layout/Main.vue';
import List from "@/components/ui/layout/List.vue";
import ListHeader from "@/components/ui/layout/ListHeader.vue";
import ListItem from "@/components/ui/layout/ListItem.vue";
import ListEmpty from "@/components/ui/layout/ListEmpty.vue";

const data = ref([]);
const searchTerm = ref('');
const isFetched = ref(false);

const routes = {
  get: '/api/applications',
};

const messages = {
  emptyData: 'Es sind noch keine Anmeldungen eingegangen.',
  emptySearch: 'Keine Anmeldung gefunden.',
};

const { sort, sortedData } = useSort(data);

function show(d) {
  return { name: 'application-show', params: { uuid: d.uuid } };
}

function onEnter(e) {
  if (e.key === 'Enter' && store.ui.hasSearch && searchTerm.value !== '') {
    fetch();
  }
}

onMounted(() => {
  fetch();
  document.addEventListener('keydown', onEnter);
});

onBeforeUnmount(() => document.removeEventListener('keydown', onEnter));

function fetch() {
  NProgress.start();
  isFetched.value = false;
  const term = searchTerm.value.trim();
  http.get(term ? `${routes.get}/${encodeURIComponent(term)}` : routes.get).then(response => {
    data.value = response.data.data;
    isFetched.value = true;
    store.ui.hasSearch = false;
    NProgress.done();
  });
}

function resetSearch() {
  store.ui.hasSearch = false;
  searchTerm.value = '';
  fetch();
}
</script>
