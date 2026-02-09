<script setup>
import { ref, nextTick, useTemplateRef, computed } from 'vue';
import { trans } from 'laravel-vue-i18n';
import { useForm } from '@inertiajs/vue3';
import { flash } from '@/methods';
import axios from 'axios';
import { DatePicker } from 'v-calendar';
import 'v-calendar/style.css';
import PrettyButton from '@/Shared/Form/PrettyButton.vue';
import PrettySpan from '@/Shared/Form/PrettySpan.vue';
import TextInput from '@/Shared/Form/TextInput.vue';
import TextArea from '@/Shared/Form/TextArea.vue';
import Errors from '@/Shared/Form/Errors.vue';
import ContactSelector from '@/Shared/Form/ContactSelector.vue';
import Dropdown from '@/Shared/Form/Dropdown.vue';
import ContactCard from '@/Shared/ContactCard.vue';
import HoverMenu from '@/Shared/HoverMenu.vue';
import { Gift } from 'lucide-vue-next';

const props = defineProps({
  data: Object,
});

const nameInput = useTemplateRef('nameInput');
const loadingState = ref('');
const errorMessage = ref('');
const localGifts = ref(props.data.gifts);
const pagination = ref(props.data.pagination);
const createGiftModalShown = ref(false);
const editMode = ref(false);
const editedGiftId = ref(null);
const localCurrencies = ref([]);
const deleteConfirmationShown = ref(false);
const giftToDelete = ref(null);
const thankYouModalShown = ref(false);
const giftForThankYou = ref(null);
const thankYouNote = ref('');

// Filtering state
const filterType = ref('all');
const filterOccasion = ref('');
const filterThankYouStatus = ref('all');
const searchQuery = ref('');

// Computed filtered gifts
const filteredGifts = computed(() => {
  let filtered = localGifts.value;

  // Filter by type
  if (filterType.value !== 'all') {
    filtered = filtered.filter((gift) => gift.type === filterType.value);
  }

  // Filter by occasion
  if (filterOccasion.value) {
    filtered = filtered.filter((gift) => gift.occasion?.id === filterOccasion.value);
  }

  // Filter by thank you status (only for received gifts)
  if (filterThankYouStatus.value !== 'all') {
    filtered = filtered.filter((gift) => {
      if (gift.type !== 'received') return false;
      return filterThankYouStatus.value === 'sent' ? gift.thank_you_sent : !gift.thank_you_sent;
    });
  }

  // Search by name (case-insensitive)
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase();
    filtered = filtered.filter((gift) => gift.name.toLowerCase().includes(query));
  }

  return filtered;
});

// Computed filter count
const filteredCount = computed(() => filteredGifts.value.length);
const totalCount = computed(() => localGifts.value.length);
const hasActiveFilters = computed(() => {
  return (
    filterType.value !== 'all' ||
    filterOccasion.value !== '' ||
    filterThankYouStatus.value !== 'all' ||
    searchQuery.value !== ''
  );
});

// Clear all filters
const clearFilters = () => {
  filterType.value = 'all';
  filterOccasion.value = '';
  filterThankYouStatus.value = 'all';
  searchQuery.value = '';
};

const form = useForm({
  type: 'received',
  name: '',
  description: '',
  estimated_price: '',
  currency_id: '',
  giver_contact_id: '',
  recipient_contact_id: '',
  gift_occasion_id: '',
  gift_state_id: '',
  life_event_id: '',
  received_at: new Date().toISOString().split('T')[0],
  given_at: '',
  bought_at: '',
  url: '',
  is_an_idea: false,
  errors: [],
});

const masks = ref({
  modelValue: 'YYYY-MM-DD',
});

const giftTypeBadgeClass = (type) => {
  return type === 'received'
    ? 'inline-block rounded-xs px-2 py-1 text-xs font-semibold bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300'
    : 'inline-block rounded-xs px-2 py-1 text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300';
};

const showCreateGiftModal = () => {
  getCurrencies();
  form.errors = [];
  errorMessage.value = '';
  editMode.value = false;
  editedGiftId.value = null;
  form.type = 'received';
  form.name = '';
  form.description = '';
  form.estimated_price = '';
  form.currency_id = '';
  form.giver_contact_id = '';
  form.recipient_contact_id = '';
  form.gift_occasion_id = '';
  form.gift_state_id = '';
  form.life_event_id = '';
  form.received_at = new Date().toISOString().split('T')[0];
  form.given_at = '';
  form.bought_at = '';
  form.url = '';
  form.is_an_idea = false;
  createGiftModalShown.value = true;

  nextTick().then(() => nameInput.value.focus());
};

const cancelGiftForm = () => {
  createGiftModalShown.value = false;
  editMode.value = false;
  editedGiftId.value = null;
  form.errors = [];
  errorMessage.value = '';
};

const showEditGiftModal = (gift) => {
  getCurrencies();
  form.errors = [];
  errorMessage.value = '';
  editMode.value = true;
  editedGiftId.value = gift.id;

  // Pre-fill form with existing gift data
  form.type = gift.type;
  form.name = gift.name;
  form.description = gift.description || '';
  form.estimated_price = gift.amount || '';
  form.currency_id = gift.currency?.id || '';
  form.giver_contact_id = gift.giver?.id || '';
  form.recipient_contact_id = gift.recipient?.id || '';
  form.gift_occasion_id = gift.occasion?.id || '';
  form.gift_state_id = gift.state?.id || '';
  form.life_event_id = gift.life_event?.id || '';
  form.received_at = gift.received_at_raw || '';
  form.given_at = gift.given_at_raw || '';
  form.bought_at = gift.bought_at_raw || '';
  form.url = gift.url || '';
  form.is_an_idea = gift.is_an_idea || false;

  createGiftModalShown.value = true;

  nextTick().then(() => nameInput.value.focus());
};

const getCurrencies = () => {
  if (localCurrencies.value.length === 0) {
    axios
      .get('/settings/preferences/currencies')
      .then((response) => {
        localCurrencies.value = response.data.data;
      })
      .catch((error) => {
        console.error('Failed to load currencies', error);
        errorMessage.value = trans('Failed to load currencies. Please try again.');
      });
  }
};

const submit = () => {
  loadingState.value = 'loading';
  errorMessage.value = '';

  if (editMode.value) {
    // Update existing gift
    const updateUrl = props.data.url.store.replace(/\/gifts$/, `/gifts/${editedGiftId.value}`);

    axios
      .put(updateUrl, form)
      .then((response) => {
        flash(trans('The gift has been updated'), 'success');

        // Find and replace the gift in the list
        const index = localGifts.value.findIndex((g) => g.id === editedGiftId.value);
        if (index !== -1) {
          localGifts.value[index] = response.data.data;
        } else {
          // Gift not in current page (paginated out), prepend it
          localGifts.value.unshift(response.data.data);
        }

        loadingState.value = '';
        createGiftModalShown.value = false;
        editMode.value = false;
        editedGiftId.value = null;
      })
      .catch((error) => {
        loadingState.value = '';
        form.errors = error.response?.data?.errors || error.response?.data || {};
        errorMessage.value = trans('Please fix the errors below');
      });
  } else {
    // Create new gift
    axios
      .post(props.data.url.store, form)
      .then((response) => {
        flash(trans('The gift has been added'), 'success');
        localGifts.value.unshift(response.data.data);
        loadingState.value = '';
        createGiftModalShown.value = false;
      })
      .catch((error) => {
        loadingState.value = '';
        form.errors = error.response?.data?.errors || error.response?.data || {};
        errorMessage.value = trans('Please fix the errors below');
      });
  }
};

const loadMore = () => {
  if (!pagination.value.has_more) return;

  loadingState.value = 'loading';
  errorMessage.value = '';

  axios
    .get(props.data.url.index, {
      params: { cursor: pagination.value.next_cursor },
    })
    .then((response) => {
      localGifts.value.push(...response.data.gifts);
      pagination.value = response.data.pagination;
      loadingState.value = '';
    })
    .catch((error) => {
      loadingState.value = '';
      errorMessage.value = trans('Failed to load more gifts. Please try again.');
      console.error('Failed to load more gifts', error);
    });
};

const showDeleteConfirmation = (gift) => {
  giftToDelete.value = gift;
  deleteConfirmationShown.value = true;
};

const cancelDelete = () => {
  giftToDelete.value = null;
  deleteConfirmationShown.value = false;
};

const deleteGift = () => {
  if (!giftToDelete.value) return;

  loadingState.value = 'loading';
  errorMessage.value = '';

  const deleteUrl = giftToDelete.value.actions.destroy;

  axios
    .delete(deleteUrl)
    .then(() => {
      flash(trans('The gift has been deleted'), 'success');

      // Remove gift from list
      const index = localGifts.value.findIndex((g) => g.id === giftToDelete.value.id);
      if (index !== -1) {
        localGifts.value.splice(index, 1);
      }

      loadingState.value = '';
      deleteConfirmationShown.value = false;
      giftToDelete.value = null;
    })
    .catch((error) => {
      loadingState.value = '';
      deleteConfirmationShown.value = false;
      errorMessage.value = trans('Failed to delete gift. Please try again.');
      console.error('Failed to delete gift', error);
      giftToDelete.value = null;
    });
};

const showThankYouModal = (gift) => {
  giftForThankYou.value = gift;
  thankYouNote.value = gift.thank_you_note || '';
  thankYouModalShown.value = true;
};

const cancelThankYou = () => {
  giftForThankYou.value = null;
  thankYouNote.value = '';
  thankYouModalShown.value = false;
};

const toggleThankYou = () => {
  if (!giftForThankYou.value) return;

  loadingState.value = 'loading';
  errorMessage.value = '';

  const thankYouUrl = giftForThankYou.value.actions.thank_you;

  axios
    .post(thankYouUrl, {
      thank_you_note: thankYouNote.value || null,
    })
    .then((response) => {
      const updatedGift = response.data.data;

      flash(
        updatedGift.thank_you_sent ? trans('Thank you marked as sent') : trans('Thank you status removed'),
        'success',
      );

      // Update gift in list
      const index = localGifts.value.findIndex((g) => g.id === giftForThankYou.value.id);
      if (index !== -1) {
        localGifts.value[index] = {
          ...localGifts.value[index],
          thank_you_sent: updatedGift.thank_you_sent,
          thank_you_sent_at: updatedGift.thank_you_sent_at,
          thank_you_note: updatedGift.thank_you_note,
        };
      }

      loadingState.value = '';
      thankYouModalShown.value = false;
      giftForThankYou.value = null;
      thankYouNote.value = '';
    })
    .catch((error) => {
      loadingState.value = '';
      errorMessage.value = trans('Failed to update thank you status. Please try again.');
      console.error('Failed to toggle thank you', error);
    });
};
</script>

<template>
  <div class="mb-10">
    <!-- title + cta -->
    <div class="mb-3 items-center justify-between border-b border-gray-200 pb-2 dark:border-gray-700 sm:flex">
      <div class="mb-2 flex items-center gap-2 sm:mb-0">
        <Gift class="h-4 w-4 text-gray-600" />

        <span class="font-semibold"> {{ $t('Gifts') }} </span>
      </div>
      <pretty-button :text="$t('Add a gift')" :icon="'plus'" :class="'w-full sm:w-fit'" @click="showCreateGiftModal" />
    </div>

    <!-- Filter Controls -->
    <div
      v-if="localGifts.length > 0"
      class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900">
      <div class="mb-3 flex items-center justify-between">
        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $t('Filter Gifts') }}</h4>
        <button
          v-if="hasActiveFilters"
          type="button"
          class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
          @click="clearFilters">
          {{ $t('Clear all filters') }}
        </button>
      </div>

      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Type Filter -->
        <div>
          <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
            {{ $t('Type') }}
          </label>
          <select
            v-model="filterType"
            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
            <option value="all">{{ $t('All') }}</option>
            <option value="received">{{ $t('Received') }}</option>
            <option value="given">{{ $t('Given') }}</option>
          </select>
        </div>

        <!-- Occasion Filter -->
        <div>
          <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
            {{ $t('Occasion') }}
          </label>
          <select
            v-model="filterOccasion"
            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
            <option value="">{{ $t('All occasions') }}</option>
            <option v-for="occasion in props.data.occasions" :key="occasion.id" :value="occasion.id">
              {{ occasion.label }}
            </option>
          </select>
        </div>

        <!-- Thank You Status Filter -->
        <div>
          <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
            {{ $t('Thank You Status') }}
          </label>
          <select
            v-model="filterThankYouStatus"
            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
            <option value="all">{{ $t('All') }}</option>
            <option value="pending">{{ $t('Pending') }}</option>
            <option value="sent">{{ $t('Sent') }}</option>
          </select>
        </div>

        <!-- Search Input -->
        <div>
          <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
            {{ $t('Search') }}
          </label>
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="$t('Search by name...')"
            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:placeholder-gray-500" />
        </div>
      </div>

      <!-- Filter Results Count -->
      <div v-if="hasActiveFilters" class="mt-3 text-xs text-gray-600 dark:text-gray-400">
        {{ $t('Showing :count of :total gifts', { count: filteredCount, total: totalCount }) }}
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div
      v-if="deleteConfirmationShown"
      class="mb-6 rounded-lg border border-red-200 bg-red-50 p-5 dark:border-red-900 dark:bg-red-950">
      <div class="mb-4">
        <h3 class="text-lg font-semibold text-red-900 dark:text-red-100">{{ $t('Delete Gift') }}</h3>
        <p class="mt-2 text-sm text-red-800 dark:text-red-200">
          {{ $t('Are you sure you want to delete') }} <strong>{{ giftToDelete?.name }}</strong
          >?
        </p>
        <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $t('This action cannot be undone.') }}</p>
      </div>
      <div class="flex gap-3">
        <pretty-button
          :text="$t('Delete')"
          :state="loadingState"
          :icon="'trash-2'"
          :class="'bg-red-600 hover:bg-red-700'"
          @click="deleteGift" />
        <pretty-span :text="$t('Cancel')" @click="cancelDelete" />
      </div>
    </div>

    <!-- Thank You Modal -->
    <div
      v-if="thankYouModalShown"
      class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-5 dark:border-yellow-900 dark:bg-yellow-950">
      <div class="mb-4">
        <h3 class="text-lg font-semibold text-yellow-900 dark:text-yellow-100">
          {{ giftForThankYou?.thank_you_sent ? $t('Update Thank You') : $t('Mark Thank You Sent') }}
        </h3>
        <p class="mt-2 text-sm text-yellow-800 dark:text-yellow-200">
          {{ $t('For gift:') }} <strong>{{ giftForThankYou?.name }}</strong>
        </p>
        <p v-if="giftForThankYou?.giver" class="mt-1 text-sm text-yellow-700 dark:text-yellow-300">
          {{ $t('From:') }} <strong>{{ giftForThankYou.giver.name }}</strong>
        </p>
      </div>
      <div class="mb-4">
        <label class="mb-2 block text-sm font-medium text-yellow-900 dark:text-yellow-100">
          {{ $t('Thank you note (optional)') }}
        </label>
        <textarea
          v-model="thankYouNote"
          rows="3"
          class="block w-full rounded-md border-yellow-300 shadow-sm focus:border-yellow-500 focus:ring focus:ring-yellow-200 focus:ring-opacity-50 dark:border-yellow-700 dark:bg-yellow-900 dark:text-yellow-100"
          :placeholder="$t('Add a note about your thank you message...')" />
      </div>
      <div class="flex gap-3">
        <pretty-button
          :text="giftForThankYou?.thank_you_sent ? $t('Update') : $t('Mark as Sent')"
          :state="loadingState"
          :icon="'check'"
          :class="'bg-yellow-600 hover:bg-yellow-700'"
          @click="toggleThankYou" />
        <pretty-span :text="$t('Cancel')" @click="cancelThankYou" />
      </div>
    </div>

    <!-- Create Gift Form -->
    <form
      v-if="createGiftModalShown"
      class="mb-6 rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
      @submit.prevent="submit()">
      <div class="border-b border-gray-200 px-5 py-3 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
          {{ editMode ? $t('Edit Gift') : $t('Add Gift') }}
        </h3>
      </div>

      <div class="border-b border-gray-200 dark:border-gray-700">
        <!-- Type selector: Received or Given -->
        <div class="border-b border-gray-200 px-5 pb-3 pt-5 dark:border-gray-700">
          <p class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ $t('Gift type') }}
            <span v-if="editMode" class="ms-1 text-xs text-gray-500 dark:text-gray-400">
              ({{ $t('Cannot be changed') }})
            </span>
          </p>
          <ul>
            <li class="me-5 inline-block">
              <div class="flex items-center">
                <input
                  id="received"
                  v-model="form.type"
                  value="received"
                  name="gift-type"
                  type="radio"
                  :disabled="editMode"
                  class="h-4 w-4 border-gray-300 text-sky-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700" />
                <label
                  for="received"
                  :class="[
                    'ms-3 block text-sm font-medium',
                    editMode
                      ? 'cursor-not-allowed text-gray-500 dark:text-gray-500'
                      : 'cursor-pointer text-gray-700 dark:text-gray-300',
                  ]">
                  {{ $t('Received') }}
                </label>
              </div>
            </li>

            <li class="me-5 inline-block">
              <div class="flex items-center">
                <input
                  id="given"
                  v-model="form.type"
                  value="given"
                  name="gift-type"
                  type="radio"
                  :disabled="editMode"
                  class="h-4 w-4 border-gray-300 text-sky-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700" />
                <label
                  for="given"
                  :class="[
                    'ms-3 block text-sm font-medium',
                    editMode
                      ? 'cursor-not-allowed text-gray-500 dark:text-gray-500'
                      : 'cursor-pointer text-gray-700 dark:text-gray-300',
                  ]">
                  {{ $t('Given') }}
                </label>
              </div>
            </li>
          </ul>
        </div>

        <!-- Name (required) -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <text-input
            ref="nameInput"
            v-model="form.name"
            :label="$t('Gift name')"
            :type="'text'"
            :autofocus="true"
            :input-class="'block w-full'"
            :required="true"
            :autocomplete="false"
            :maxlength="255"
            @esc-key-pressed="cancelGiftForm" />
        </div>

        <!-- Giver (for received gifts) or Recipient (for given gifts) -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <contact-selector
            v-if="form.type === 'received'"
            v-model="form.giver_contact_id"
            :data="props.data.contacts"
            :required="true"
            :label="$t('Who gave this gift?')"
            :placeholder="$t('Search for a contact')" />

          <contact-selector
            v-if="form.type === 'given'"
            v-model="form.recipient_contact_id"
            :data="props.data.contacts"
            :required="true"
            :label="$t('Who received this gift?')"
            :placeholder="$t('Search for a contact')" />
        </div>

        <!-- Occasion dropdown -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <dropdown
            v-model="form.gift_occasion_id"
            :data="props.data.occasions"
            :required="false"
            :placeholder="$t('Choose an occasion')"
            :dropdown-class="'block w-full'"
            :label="$t('Occasion')" />
        </div>

        <!-- State dropdown -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <dropdown
            v-model="form.gift_state_id"
            :data="props.data.states"
            :required="false"
            :placeholder="$t('Choose a state')"
            :dropdown-class="'block w-full'"
            :label="$t('State')" />
        </div>

        <!-- Life Event dropdown -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <dropdown
            v-model="form.life_event_id"
            :data="props.data.life_events"
            :required="false"
            :placeholder="$t('Choose a life event')"
            :dropdown-class="'block w-full'"
            :label="$t('Life Event')" />
        </div>

        <!-- Price + Currency -->
        <div class="flex border-b border-gray-200 p-5 dark:border-gray-700">
          <text-input
            v-model="form.estimated_price"
            :label="$t('Price')"
            :help="$t('Enter amount in cents (e.g., 2500 for $25.00)')"
            :type="'number'"
            :input-class="'w-full'"
            :required="false"
            :min="0"
            :autocomplete="false"
            @esc-key-pressed="cancelGiftForm" />

          <dropdown
            v-model="form.currency_id"
            :data="localCurrencies"
            :required="false"
            :class="'mb-5 ms-3'"
            :placeholder="$t('Currency')"
            :dropdown-class="'block'"
            :label="$t('Currency')" />
        </div>

        <!-- Dates -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <div v-if="form.type === 'received'" class="mb-4">
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ $t('Date received') }}
            </label>
            <DatePicker
              v-model="form.received_at"
              :masks="masks"
              :model-config="{ type: 'string', mask: 'YYYY-MM-DD' }">
              <template #default="{ inputValue, inputEvents }">
                <input
                  :value="inputValue"
                  v-on="inputEvents"
                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-900" />
              </template>
            </DatePicker>
          </div>

          <div v-if="form.type === 'given'" class="mb-4">
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ $t('Date given') }}
            </label>
            <DatePicker v-model="form.given_at" :masks="masks" :model-config="{ type: 'string', mask: 'YYYY-MM-DD' }">
              <template #default="{ inputValue, inputEvents }">
                <input
                  :value="inputValue"
                  v-on="inputEvents"
                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-900" />
              </template>
            </DatePicker>
          </div>

          <div class="mb-4">
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ $t('Date bought') }}
            </label>
            <DatePicker v-model="form.bought_at" :masks="masks" :model-config="{ type: 'string', mask: 'YYYY-MM-DD' }">
              <template #default="{ inputValue, inputEvents }">
                <input
                  :value="inputValue"
                  v-on="inputEvents"
                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-700 dark:bg-gray-900" />
              </template>
            </DatePicker>
          </div>
        </div>

        <!-- Description -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <text-area
            v-model="form.description"
            :label="$t('Description')"
            :rows="4"
            :maxlength="65535"
            :textarea-class="'block w-full'" />
        </div>

        <!-- URL -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <text-input
            v-model="form.url"
            :label="$t('URL (optional link)')"
            :type="'url'"
            :input-class="'block w-full'"
            :maxlength="255"
            @esc-key-pressed="cancelGiftForm" />
        </div>

        <!-- Is an idea checkbox -->
        <div class="border-b border-gray-200 p-5 dark:border-gray-700">
          <div class="flex items-center">
            <input
              id="is_an_idea"
              v-model="form.is_an_idea"
              type="checkbox"
              class="h-4 w-4 rounded border-gray-300 text-sky-500 focus:ring-indigo-500 dark:border-gray-700" />
            <label for="is_an_idea" class="ms-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ $t('This is a gift idea (not yet purchased)') }}
            </label>
          </div>
        </div>

        <!-- Error display -->
        <div v-if="Object.keys(form.errors).length > 0" class="border-b border-gray-200 p-5 dark:border-gray-700">
          <errors :errors="form.errors" />
        </div>
      </div>

      <!-- Form actions -->
      <div class="flex justify-between p-5">
        <pretty-span :text="$t('Cancel')" :class="'me-3'" @click="cancelGiftForm" />
        <pretty-button :text="$t('Save')" :state="loadingState" :icon="'check'" :class="'save'" />
      </div>
    </form>

    <!-- gifts list -->
    <div v-if="filteredGifts.length > 0">
      <div
        v-for="gift in filteredGifts"
        :key="gift.id"
        class="mb-4 rounded-xs border border-gray-200 p-3 last:mb-0 dark:border-gray-700 dark:bg-gray-900">
        <!-- Header -->
        <div class="mb-2 flex items-start justify-between">
          <div class="flex-1">
            <h3 class="text-lg font-semibold">{{ gift.name }}</h3>
            <div class="mt-1 flex gap-2">
              <span :class="giftTypeBadgeClass(gift.type)">
                {{ gift.type === 'received' ? $t('Received') : $t('Given') }}
              </span>
              <span v-if="gift.amount_formatted" class="text-sm text-gray-600 dark:text-gray-400">
                {{ gift.amount_formatted }}
              </span>
            </div>
          </div>
          <div>
            <hover-menu
              :show-edit="true"
              :show-delete="true"
              @edit="showEditGiftModal(gift)"
              @delete="showDeleteConfirmation(gift)" />
          </div>
        </div>

        <!-- Giver/Recipient -->
        <div v-if="gift.giver || gift.recipient" class="mb-2 flex items-center gap-2">
          <span class="text-sm text-gray-600 dark:text-gray-400">
            {{ gift.type === 'received' ? $t('From:') : $t('To:') }}
          </span>
          <contact-card v-if="gift.giver" :contact="gift.giver" :avatar-classes="'h-5 w-5 rounded-full'" />
          <contact-card v-if="gift.recipient" :contact="gift.recipient" :avatar-classes="'h-5 w-5 rounded-full'" />
        </div>

        <!-- Occasion, State, Life Event & Date -->
        <div class="mb-2 flex flex-wrap gap-4 text-sm text-gray-600 dark:text-gray-400">
          <span v-if="gift.occasion">
            <strong>{{ $t('Occasion:') }}</strong> {{ gift.occasion.label }}
          </span>
          <span v-if="gift.state">
            <strong>{{ $t('State:') }}</strong> {{ gift.state.label }}
          </span>
          <span v-if="gift.life_event">
            <strong>{{ $t('Life Event:') }}</strong> {{ gift.life_event.label }}
          </span>
          <span v-if="gift.received_at || gift.given_at">
            <strong>{{ $t('Date:') }}</strong> {{ gift.received_at || gift.given_at }}
          </span>
        </div>

        <!-- Thank You Badge / Button -->
        <div v-if="gift.type === 'received'" class="mb-2">
          <button
            v-if="gift.thank_you_sent"
            type="button"
            class="inline-flex items-center rounded-xs bg-yellow-100 px-2 py-1 text-xs font-semibold text-yellow-800 transition hover:bg-yellow-200 dark:bg-yellow-900 dark:text-yellow-300 dark:hover:bg-yellow-800"
            @click="showThankYouModal(gift)">
            ✓ {{ $t('Thank you sent') }}
            <span v-if="gift.thank_you_sent_at" class="ms-1 font-normal"> ({{ gift.thank_you_sent_at }}) </span>
          </button>
          <button
            v-else
            type="button"
            class="inline-flex items-center rounded-xs border border-yellow-300 bg-white px-2 py-1 text-xs font-semibold text-yellow-700 transition hover:bg-yellow-50 dark:border-yellow-700 dark:bg-gray-800 dark:text-yellow-400 dark:hover:bg-gray-700"
            @click="showThankYouModal(gift)">
            {{ $t('Mark thank you sent') }}
          </button>
        </div>

        <!-- Description -->
        <p v-if="gift.description" class="text-sm text-gray-700 dark:text-gray-300">
          {{ gift.description }}
        </p>
      </div>

      <!-- Error message -->
      <div
        v-if="errorMessage"
        class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
        {{ errorMessage }}
      </div>

      <!-- Load more button -->
      <div v-if="pagination.has_more" class="mt-4 text-center">
        <pretty-button
          :text="$t('Load more')"
          :state="loadingState"
          :icon="'refresh-cw'"
          :class="'w-full sm:w-auto'"
          @click="loadMore" />
      </div>
    </div>

    <!-- empty state -->
    <div
      v-else-if="localGifts.length === 0"
      class="rounded-lg border border-gray-200 bg-white p-8 text-center dark:border-gray-700 dark:bg-gray-900">
      <Gift class="mx-auto mb-4 h-16 w-16 text-gray-300 dark:text-gray-600" />
      <p class="mb-4 text-lg font-semibold text-gray-700 dark:text-gray-300">
        {{ $t('No gifts recorded yet') }}
      </p>
      <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        {{ $t('Start tracking gifts given and received for this contact.') }}
      </p>
      <pretty-button :text="$t('Add your first gift')" :icon="'plus'" @click="showCreateGiftModal" />
    </div>

    <!-- filtered empty state -->
    <div
      v-else
      class="rounded-lg border border-yellow-200 bg-yellow-50 p-8 text-center dark:border-yellow-900 dark:bg-yellow-950">
      <Gift class="mx-auto mb-4 h-16 w-16 text-yellow-300 dark:text-yellow-600" />
      <p class="mb-4 text-lg font-semibold text-yellow-900 dark:text-yellow-200">
        {{ $t('No gifts match your filters') }}
      </p>
      <p class="mb-6 text-sm text-yellow-700 dark:text-yellow-300">
        {{ $t('Try adjusting your filters or clearing them to see all gifts.') }}
      </p>
      <pretty-button :text="$t('Clear filters')" :icon="'filter-x'" @click="clearFilters" />
    </div>
  </div>
</template>
