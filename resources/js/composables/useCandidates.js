import { ref, computed } from 'vue';
import { validateRequired, validateEmail } from '@/lib/utils';

function emptyCandidate() {
  return {
    salutation: null,
    name: null,
    firstname: null,
    email: null,
    application: null,
  };
}

// The offer mail greets «Guten Tag {salutation} {name}»: without Frau/Herr,
// «Guten Tag Anna Muster»
const salutations = { frau: 'Frau', herr: 'Herr' };

function isComplete(candidate) {
  return validateRequired(candidate.name) && validateRequired(candidate.firstname) && validateEmail(candidate.email);
}

function isEmpty(candidate) {
  return !candidate.salutation && !candidate.firstname && !candidate.name && !candidate.email;
}

/**
 * The recipients of an offer (create and edit form)
 */
export function useCandidates({ valid = false } = {}) {
  const candidates = ref([emptyCandidate()]);
  const isValid = ref(valid);

  function addCandidate() {
    candidates.value.push(emptyCandidate());
    isValid.value = false;
  }

  function removeCandidate() {
    candidates.value.pop();
    isValid.value = true;
  }

  function resetCandidates() {
    candidates.value = [emptyCandidate()];
  }

  function validate(event, candidate) {
    if (isComplete(candidate)) {
      event.target.classList.remove('is-invalid');
      isValid.value = true;
      return true;
    }
    if (event.target.type == 'email' && validateEmail(event.target.value)) {
      event.target.classList.remove('is-invalid');
      return;
    }
    if (event.target.type == 'text' && validateRequired(event.target.value)) {
      event.target.classList.remove('is-invalid');
      return;
    }
    event.target.classList.add('is-invalid');
    isValid.value = false;
  }

  // A sign-up (main person) as recipient: into the first empty row, else a new one
  function pickCandidate(application) {
    const candidate = {
      salutation: salutations[application.salutation] ?? application.first_name,
      firstname: application.first_name,
      name: application.last_name,
      email: application.email,
      application: application.uuid,
    };
    const index = candidates.value.findIndex(isEmpty);
    if (index === -1) {
      candidates.value.push(candidate);
    } else {
      candidates.value[index] = { ...candidates.value[index], ...candidate };
    }
    isValid.value = candidates.value.every(isComplete);
  }

  // Uuids of the sign-ups among the recipients
  const pickedApplications = computed(() => candidates.value.map(candidate => candidate.application).filter(Boolean));

  // «a», «a und b», «a, b und c» (the confirm dialog)
  const candidateList = computed(() => {
    const emails = candidates.value.map(candidate => candidate.email);
    if (emails.length <= 2) {
      return emails.join(' und ');
    }
    return `${emails.slice(0, -1).join(', ')} und ${emails[emails.length - 1]}`;
  });

  return { candidates, isValid, addCandidate, removeCandidate, resetCandidates, validate, candidateList, pickCandidate, pickedApplications };
}
