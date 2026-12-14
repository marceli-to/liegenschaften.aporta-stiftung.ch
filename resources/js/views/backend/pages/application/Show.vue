<template>
<div>
  <site-header :view="'application'"></site-header>
  <site-main v-if="isFetched">
    <div class="mb-15x">
      <nav class="page-menu content-block">
        <ul>
          <li>
            <router-link :to="{name: 'applications'}">
              <icon-arrow-left :size="'md'" />
              <span>Zurück</span>
            </router-link>
          </li>
        </ul>
      </nav>
    </div>
    <apartment-wrapper class="application">
      <h2>{{ application.name }}&nbsp;&nbsp;<em>Anmeldung vom {{ application.submitted_on }}</em></h2>
      <apartment-grid>
        <div class="span-6 line-after">
          <div class="application-people">
            <div v-for="applicant in application.applicants" :key="applicant.title">
              <h2>{{ applicant.title }}</h2>
              <rows :rows="applicant.person" />
              <h3 class="mt-8x">Beruf</h3>
              <rows :rows="applicant.work" />
              <h3 class="mt-8x">Aktuelle Wohnsituation</h3>
              <rows :rows="applicant.housing" />
            </div>
          </div>
        </div>
        <div class="span-4">
          <h2>Wohnungswunsch</h2>
          <rows :rows="application.wish" />
          <h2 class="mt-12x">Haushalt</h2>
          <rows :rows="application.household" />
          <template v-if="application.offers.length">
            <h2 class="mt-12x">Angeboten</h2>
            <apartment-row-header>
              <div class="span-2">Objekt</div>
              <div class="span-1">Datum</div>
              <div class="span-1">Antwort</div>
            </apartment-row-header>
            <apartment-row v-for="offer in application.offers" :key="offer.uuid">
              <div class="span-2">
                <router-link :to="{name: 'apartment-show', params: { uuid: offer.apartment_uuid, single: 1 }}" v-if="offer.apartment_uuid">{{ offer.apartment }}</router-link>
                <template v-else>{{ offer.apartment }}</template>
              </div>
              <div class="span-1">{{ offer.sent_at ?? 'in Versand' }}</div>
              <div class="span-1">{{ offer.reply ?? '–' }}</div>
            </apartment-row>
          </template>
          <template v-if="application.remarks">
            <h2 class="mt-12x">Bemerkungen</h2>
            <apartment-row>
              <div class="span-4 is-first" style="white-space: pre-line">{{ application.remarks }}</div>
            </apartment-row>
          </template>
        </div>
      </apartment-grid>
    </apartment-wrapper>
  </site-main>
</div>
</template>
<script setup>
import { ref, h, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import NProgress from 'nprogress';
import http from '@/lib/http';
import IconArrowLeft from "@/components/ui/icons/ArrowLeft.vue";
import SiteHeader from '@/views/backend/layout/Header.vue';
import SiteMain from '@/views/backend/layout/Main.vue';
import ApartmentWrapper from "@/components/ui/apartment/Wrapper.vue";
import ApartmentGrid from "@/components/ui/apartment/Grid.vue";
import ApartmentRow from "@/components/ui/apartment/Row.vue";
import ApartmentRowHeader from "@/components/ui/apartment/RowHeader.vue";

// Labelled rows as the API sends them: [{ label, value }]
const Rows = (props) => props.rows.map((row, index) => h(ApartmentRow, { key: row.label }, () => [
  h('div', { class: ['span-2', index == 0 ? 'is-first' : ''] }, [h('label', row.label)]),
  h('div', { class: ['span-2 is-value', index == 0 ? 'is-first' : ''] }, row.value),
]));
Rows.props = ['rows'];

const route = useRoute();
const application = ref(null);
const isFetched = ref(false);

onMounted(() => {
  NProgress.start();
  http.get(`/api/application/${route.params.uuid}`).then(response => {
    application.value = response.data.data;
    isFetched.value = true;
    NProgress.done();
  }).catch(() => {
    NProgress.done();
  });
});
</script>
