/**
 * The sheet's default width, as on the design board: details beside the
 * conversation. People can drag it between the min and max.
 */
export const TASK_SHEET_DEFAULT_WIDTH_PX = 1080;
export const TASK_SHEET_MIN_WIDTH_PX = 420;
export const TASK_SHEET_MAX_WIDTH_PX = 1400;

/** The modal: 1240px wide and 96% of the screen tall, centered. */
export const TASK_DETAIL_MODAL_WIDTH_CLASS =
    'w-[min(calc(100vw-2rem),1240px)] max-w-[1240px]';

export const TASK_DETAIL_MODAL_WIDTH_BEHIND_NESTED_CLASS =
    'w-[min(calc(100vw-2rem),calc(1240px+1cm))] max-w-[calc(1240px+1cm)]';

export const TASK_DETAIL_MODAL_HEIGHT_CLASS = 'h-[96vh] max-h-[96vh]';

/** On phones the sheet and the modal fill the screen. */
export const TASK_DETAIL_PHONE_FULL_SCREEN_CLASS =
    'max-sm:h-dvh max-sm:max-h-dvh max-sm:w-screen! max-sm:max-w-none! max-sm:rounded-none max-sm:border-0';

export const TASK_DETAIL_PANEL_BEHIND_NESTED_SHIFT_CLASS =
    'sm:-translate-x-[0.5cm]';

export const TASK_DETAIL_PANEL_LAYER_TRANSITION_CLASS =
    'transition-[width,max-width,transform] duration-300 ease-out';

export const TASK_DETAIL_NESTED_OVERLAY_CLASS = 'z-[60] bg-black/50';
export const TASK_DETAIL_NESTED_CONTENT_CLASS = 'z-[60] sm:translate-x-[0.5cm]';

/** Quiet 32px icon buttons in the task's top line, 44px on touch screens. */
export const TASK_SHEET_ICON_BUTTON_CLASS =
    'inline-flex size-8 shrink-0 items-center justify-center rounded-[7px] text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 pointer-coarse:size-11';
