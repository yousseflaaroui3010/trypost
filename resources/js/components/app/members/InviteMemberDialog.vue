<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { IconCopy } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import MemberAccessFields from '@/components/app/members/MemberAccessFields.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { copyToClipboard } from '@/lib/utils';
import { store as storeInvite } from '@/routes/app/invites';
import type { SentInvite } from '@/types/app/members';

const open = defineModel<boolean>('open', { default: false });
const page = usePage();
const sentInvite = ref<SentInvite | null>(null);

const closeDialog = (): void => {
    open.value = false;
};

const isAdmin = ref(false);
const requiresApproval = ref(false);

const onSuccess = (): void => {
    isAdmin.value = false;
    requiresApproval.value = false;
    sentInvite.value =
        (page.flash as { invite?: SentInvite } | undefined)?.invite ?? null;
};

const copyInviteLink = (): void => {
    if (!sentInvite.value) {
        return;
    }

    copyToClipboard(
        sentInvite.value.accept_url,
        trans('settings.members.invite.link_copied'),
    );
};

watch(open, (isOpen) => {
    if (isOpen) {
        return;
    }

    sentInvite.value = null;
});
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg" data-testid="invite-member-dialog">
            <template v-if="sentInvite">
                <DialogHeader>
                    <DialogTitle>{{
                        $t('settings.members.invite.link_title')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            $t('settings.members.invite.link_description', {
                                email: sentInvite.email,
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>
                <Input
                    :model-value="sentInvite.accept_url"
                    readonly
                    data-testid="invite-link-url"
                />
                <DialogFooter>
                    <Button
                        variant="ghost"
                        type="button"
                        data-testid="invite-link-done"
                        @click="closeDialog"
                    >
                        {{ $t('settings.members.invite.done') }}
                    </Button>
                    <Button
                        type="button"
                        data-testid="invite-link-copy"
                        @click="copyInviteLink"
                    >
                        <IconCopy class="size-4" />
                        {{ $t('settings.members.invite.copy_link') }}
                    </Button>
                </DialogFooter>
            </template>
            <template v-else>
            <DialogHeader>
                <DialogTitle>{{
                    $t('settings.members.invite.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ $t('settings.members.invite.description') }}
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="storeInvite.form()"
                class="space-y-4"
                v-slot="{ errors, processing }"
                @success="onSuccess"
            >
                <div class="grid gap-2">
                    <Label for="invite-email">{{
                        $t('settings.members.invite.email')
                    }}</Label>
                    <Input
                        id="invite-email"
                        name="email"
                        type="email"
                        data-testid="invite-email"
                        :placeholder="
                            $t('settings.members.invite.email_placeholder')
                        "
                    />
                    <InputError :message="errors.email" />
                </div>

                <MemberAccessFields
                    v-model:is-admin="isAdmin"
                    v-model:requires-approval="requiresApproval"
                />
                <InputError
                    :message="errors.is_admin ?? errors.requires_approval"
                />

                <DialogFooter>
                    <Button
                        variant="ghost"
                        type="button"
                        data-testid="invite-member-cancel"
                        @click="closeDialog"
                    >
                        {{ $t('settings.members.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        :disabled="processing"
                        data-testid="invite-member-submit"
                    >
                        {{ $t('settings.members.invite.submit') }}
                    </Button>
                </DialogFooter>
            </Form>
            </template>
        </DialogContent>
    </Dialog>
</template>
