<style>
    .aprobar-plan-modal {
        width: min(100% - 32px, 760px);
        max-width: none;
        overflow: hidden;
    }

    .aprobar-plan-modal .modal-header {
        align-items: flex-start;
        gap: 14px;
        padding: 22px 24px;
        background:
            radial-gradient(circle at 92% -40%, rgba(7, 143, 160, 0.18), transparent 42%),
            linear-gradient(135deg, var(--surface), var(--surface-soft));
    }

    .aprobar-plan-modal__heading {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }

    .aprobar-plan-modal__icon,
    .aprobar-plan-modal__patient-icon {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        color: var(--teal-dark);
        background: rgba(7, 143, 160, 0.12);
    }

    .aprobar-plan-modal__icon {
        width: 42px;
        height: 42px;
        border: 1px solid rgba(7, 143, 160, 0.18);
        border-radius: 13px;
    }

    .aprobar-plan-modal__icon svg,
    .aprobar-plan-modal__patient-icon svg,
    .aprobar-plan-modal__notice-icon svg {
        width: 21px;
        height: 21px;
        fill: none;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.8;
    }

    .aprobar-plan-modal__eyebrow {
        display: block;
        margin-bottom: 3px;
        color: var(--teal-dark);
        font-size: 11px;
        font-weight: 750;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .aprobar-plan-modal .modal-header h3 {
        margin: 0;
        font-size: 18px;
    }

    .aprobar-plan-modal__subtitle {
        max-width: 520px;
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12.5px;
        line-height: 1.45;
    }

    .aprobar-plan-modal .modal-body {
        display: flex;
        flex-direction: column;
        gap: 16px;
        padding: 22px 24px 24px;
    }

    .aprobar-plan-modal__notice {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 13px 14px;
        border: 1px solid color-mix(in srgb, var(--teal) 20%, var(--line));
        border-radius: 13px;
        background: color-mix(in srgb, var(--teal) 7%, var(--surface));
        color: var(--ink);
    }

    .aprobar-plan-modal__notice-icon {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 28px;
        height: 28px;
        border-radius: 9px;
        color: var(--teal-dark);
        background: rgba(7, 143, 160, 0.12);
    }

    .aprobar-plan-modal__notice strong,
    .aprobar-plan-modal__notice p {
        display: block;
        margin: 0;
    }

    .aprobar-plan-modal__notice strong {
        font-size: 13px;
    }

    .aprobar-plan-modal__notice p {
        margin-top: 2px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.45;
    }

    .aprobar-plan-modal__patient {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 14px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--surface-soft);
    }

    .aprobar-plan-modal__patient-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
    }

    .aprobar-plan-modal__patient-label,
    .aprobar-plan-modal__patient-name,
    .aprobar-plan-modal__patient-file {
        display: block;
    }

    .aprobar-plan-modal__patient-label {
        margin-bottom: 2px;
        color: var(--muted);
        font-size: 11px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .aprobar-plan-modal__patient-name {
        color: var(--ink);
        font-size: 14px;
        font-weight: 750;
    }

    .aprobar-plan-modal__patient-file {
        margin-top: 2px;
        color: var(--muted);
        font-size: 12px;
    }

    .aprobar-plan-modal__summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 9px;
    }

    .aprobar-plan-modal__summary-item {
        min-width: 0;
        padding: 12px 13px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--surface);
    }

    .aprobar-plan-modal__summary-label,
    .aprobar-plan-modal__summary-value {
        display: block;
    }

    .aprobar-plan-modal__summary-label {
        overflow: hidden;
        color: var(--muted);
        font-size: 11px;
        font-weight: 650;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .aprobar-plan-modal__summary-value {
        margin-top: 3px;
        color: var(--ink);
        font-size: 21px;
        font-weight: 780;
        line-height: 1;
    }

    .aprobar-plan-modal__details {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-height: 84px;
    }

    .aprobar-plan-section {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--surface);
    }

    .aprobar-plan-section__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--surface-soft);
    }

    .aprobar-plan-section__title {
        color: var(--ink);
        font-size: 12.5px;
        font-weight: 750;
    }

    .aprobar-plan-section__count {
        display: inline-grid;
        place-items: center;
        min-width: 24px;
        height: 22px;
        padding: 0 7px;
        border-radius: 999px;
        color: var(--teal-dark);
        background: rgba(7, 143, 160, 0.12);
        font-size: 11px;
        font-weight: 750;
    }

    .aprobar-plan-section__list {
        display: flex;
        flex-direction: column;
        gap: 1px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .aprobar-plan-section__item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 11px 14px;
        border-bottom: 1px solid color-mix(in srgb, var(--line) 65%, transparent);
    }

    .aprobar-plan-section__item:last-child {
        border-bottom: 0;
    }

    .aprobar-plan-section__marker {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 20px;
        height: 20px;
        margin-top: 1px;
        border-radius: 50%;
        color: var(--teal-dark);
        background: rgba(7, 143, 160, 0.11);
        font-size: 11px;
        font-weight: 800;
    }

    .aprobar-plan-section__item-title,
    .aprobar-plan-section__item-meta {
        display: block;
    }

    .aprobar-plan-section__item-title {
        color: var(--ink);
        font-size: 12.5px;
        font-weight: 650;
        line-height: 1.4;
    }

    .aprobar-plan-section__item-meta {
        margin-top: 2px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.4;
    }

    .aprobar-plan-modal__state {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 84px;
        padding: 18px;
        border: 1px dashed var(--line);
        border-radius: 13px;
        color: var(--muted);
        font-size: 12.5px;
        text-align: center;
    }

    .aprobar-plan-modal__state--empty {
        color: var(--success);
        background: color-mix(in srgb, var(--success-bg) 50%, var(--surface));
    }

    .aprobar-plan-modal__state--error {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger-bg) 48%, var(--surface));
    }

    .aprobar-plan-modal__state--loading::before {
        width: 14px;
        height: 14px;
        margin-right: 8px;
        border: 2px solid color-mix(in srgb, var(--teal) 25%, transparent);
        border-top-color: var(--teal);
        border-radius: 50%;
        animation: aprobar-plan-spin 0.75s linear infinite;
        content: '';
    }

    @keyframes aprobar-plan-spin {
        to {
            transform: rotate(360deg);
        }
    }

    .aprobar-plan-modal__note {
        margin: 0;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.45;
    }

    .aprobar-plan-modal .modal-footer {
        gap: 9px;
        padding: 14px 24px;
    }

    .aprobar-plan-modal .modal-footer .btn-primary {
        min-width: 190px;
    }

    @media (max-width: 560px) {
        .aprobar-plan-modal {
            width: 100%;
        }

        .aprobar-plan-modal__summary {
            grid-template-columns: 1fr;
        }

        .aprobar-plan-modal .modal-footer {
            align-items: stretch;
            flex-direction: column-reverse;
        }

        .aprobar-plan-modal .modal-footer .btn,
        .aprobar-plan-modal .modal-footer .btn-primary {
            width: 100%;
            min-width: 0;
        }
    }
</style>
