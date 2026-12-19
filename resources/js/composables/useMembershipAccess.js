import { computed, unref } from 'vue';

/**
 * Portal account vs paid association membership.
 * Approved applicants stay "active" for login but are not full members until dues are paid.
 */
export function useMembershipAccess(memberUserRef) {
    const member = computed(() => unref(memberUserRef)?.member ?? null);

    const renewal = computed(() => member.value?.renewal ?? {});

    const awaitingMembershipPayment = computed(() => {
        if (!member.value) {
            return false;
        }

        if (renewal.value.awaiting_membership_payment) {
            return true;
        }

        const number = String(member.value.membership_number || '');

        return member.value.status === 'active' && number.startsWith('MEM-');
    });

    const hasPaidMembership = computed(() => Boolean(
        member.value
        && member.value.status === 'active'
        && !awaitingMembershipPayment.value,
    ));

    const membershipDisplay = computed(() => {
        if (!member.value) {
            return null;
        }

        if (awaitingMembershipPayment.value) {
            return {
                key: 'payment_required',
                label: 'Payment required',
                description: 'Your application is approved. Pay the membership fee to activate your ID card, certificate, and directory listing.',
                badgeClass: 'bg-amber-100 text-amber-900 ring-1 ring-amber-200/80',
            };
        }

        if (member.value.status === 'active') {
            return {
                key: 'active',
                label: 'Active member',
                description: 'Your membership dues are confirmed. Credentials and member benefits are available.',
                badgeClass: 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200/80',
            };
        }

        return {
            key: member.value.status,
            label: String(member.value.status || 'inactive').replaceAll('_', ' '),
            description: '',
            badgeClass: 'bg-slate-100 text-slate-700',
        };
    });

    return {
        member,
        renewal,
        awaitingMembershipPayment,
        hasPaidMembership,
        membershipDisplay,
    };
}
