<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowUpRight, ChevronLeft, ChevronRight, Copy, Plus, Search } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';
import AppShell from '../components/AppShell.vue';

const props = defineProps({ site: Object, viewer: Object, urls: Object, current: String, search: String,
    invitations: Object, createUrl: String, mediaServers: Array, createdLink: String });
const searchTerm = ref(props.search);
const editor = ref(null);
const copied = ref(false);
const form = useForm({ label: '', server: null, libraries: [], expires: 7, max_uses: 1, access_days: null });
const selected = computed(() => props.mediaServers.find(server => server.id === form.server));
watch(() => form.server, () => { form.libraries = []; });
watch(() => props.search, value => { searchTerm.value = value; });
watch(() => props.createdLink, () => { copied.value = false; });

function search() {
    router.get(props.urls.invitations, { search: searchTerm.value || undefined }, { preserveState: true, replace: true });
}

function create() {
    form.post(props.createUrl, {
        preserveScroll: true,
        onSuccess: () => { form.reset(); editor.value?.close(); },
    });
}

async function copy() {
    if (!props.createdLink) return;
    try {
        await navigator.clipboard.writeText(props.createdLink);
        copied.value = true;
    } catch {
        const input = document.getElementById('invitation-url');
        await nextTick();
        input?.select();
    }
}
</script>

<template>
    <AppShell title="Invitations" :site="site" :viewer="viewer" :urls="urls" :current="current">
        <header class="page-header">
            <div><p class="eyebrow">Club management</p><h1>Invitations</h1></div>
            <button v-if="createUrl && mediaServers.length" class="button primary" type="button" @click="editor.showModal()"><Plus :size="18" /> New invitation</button>
        </header>
        <section v-if="createdLink" class="surface section share" aria-live="polite">
            <label for="invitation-url">Invitation ready to share</label>
            <div class="inline"><input id="invitation-url" :value="createdLink" readonly><button class="button secondary" type="button" @click="copy"><Copy :size="16" /> {{ copied ? 'Copied' : 'Copy link' }}</button></div>
        </section>
        <p v-if="createUrl && !mediaServers.length" class="muted">Add an enabled media server in Management to create invitations.</p>
        <section class="surface section">
            <form class="search inline" @submit.prevent="search">
                <label class="sr-only" for="search">Search invitations</label>
                <input id="search" v-model="searchTerm" type="search" placeholder="Invitation or server">
                <button class="button secondary"><Search :size="16" /> Search</button>
            </form>
            <div v-if="invitations.data.length" class="table-wrap">
                <table>
                    <thead><tr><th>Invitation</th><th>Uses</th><th>Expires</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody><tr v-for="invite in invitations.data" :key="invite.id">
                        <td><strong>{{ invite.name }}</strong><small>{{ invite.servers.join(', ') }}</small></td>
                        <td>{{ invite.uses }} / {{ invite.limit ?? '∞' }}</td>
                        <td>{{ invite.expiry ?? 'No expiry' }}</td>
                        <td><span class="pill" :class="{ good: !invite.problem }" :title="invite.problem">{{ invite.problem ? 'Unavailable' : 'Available' }}</span></td>
                        <td><a v-if="invite.edit" class="text-link" :href="invite.edit" :aria-label="`Manage ${invite.name}`"><ArrowUpRight :size="18" /></a></td>
                    </tr></tbody>
                </table>
            </div>
            <p v-else class="muted">No invitations found.</p>
            <nav v-if="invitations.last_page > 1" class="pagination" aria-label="Invitation pages">
                <Link v-if="invitations.prev_page_url" class="icon-button" :href="invitations.prev_page_url" aria-label="Previous page"><ChevronLeft :size="20" /></Link>
                <span>Page {{ invitations.current_page }} of {{ invitations.last_page }}</span>
                <Link v-if="invitations.next_page_url" class="icon-button" :href="invitations.next_page_url" aria-label="Next page"><ChevronRight :size="20" /></Link>
            </nav>
        </section>
        <dialog ref="editor" class="surface editor" aria-labelledby="create-heading">
            <form @submit.prevent="create">
                <h2 id="create-heading">New invitation</h2>
                <label>Label <input v-model="form.label" maxlength="120" placeholder="Optional"></label>
                <label>Media server
                    <select v-model="form.server" required><option :value="null" disabled>Choose a server</option><option v-for="server in mediaServers" :key="server.id" :value="server.id">{{ server.name }} · {{ server.type }}</option></select>
                </label>
                <fieldset v-if="selected?.libraries.length" class="library-list"><legend>Libraries</legend>
                    <p class="muted">Leave the selection empty to include all libraries.</p>
                    <label v-for="library in selected.libraries" :key="library.id"><input v-model="form.libraries" type="checkbox" :value="library.id"> {{ library.name }}</label>
                </fieldset>
                <div class="form-grid">
                    <label>Link expires after (days)<input v-model.number="form.expires" type="number" min="1" max="365" required></label>
                    <label>Maximum uses<input v-model.number="form.max_uses" type="number" min="1" max="1000" placeholder="Unlimited"></label>
                    <label>Access duration (days)<input v-model.number="form.access_days" type="number" min="1" max="3650" placeholder="Unlimited"></label>
                </div>
                <ul v-if="form.hasErrors" class="errors" role="alert"><li v-for="(error, field) in form.errors" :key="field">{{ error }}</li></ul>
                <div class="dialog-actions"><button class="button secondary" type="button" @click="editor.close()">Cancel</button><button class="button primary" :disabled="form.processing">Create link</button></div>
            </form>
        </dialog>
    </AppShell>
</template>
