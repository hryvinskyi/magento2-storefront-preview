/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The messages between an editor and the storefront page in its preview frame, both ways.
 *
 * The two are documents of their own, often on two origins, so neither can call the other: everything between them is
 * a message posted to the other's window. Every preview has the messages named here; a consumer adds its own with a
 * reader for each, and both sides are given all of them, typed.
 *
 * A message is read only in the shape its builder writes: on the consumer's channel, under a name of its direction,
 * with every field it needs of the kind it needs. What is read is built again from those fields, so nothing posted
 * travels on as it arrived. Who may post, by origin and by window, each side checks before it reads.
 */

/** What became of a kept draft the frame was asked to show. */
export type DrawnOutcome = 'shown' | 'expired' | 'refused';

/** How the frame behaves: parts are picked to be edited, or the page is tried as a visitor would. */
export type PreviewMode = 'edit' | 'try';

/** The fields of a message as they were posted, not checked yet. */
export type PostedFields = Readonly<Record<string, unknown>>;

type NoFields = Readonly<Record<never, never>>;

/** The table of a consumer that adds no message in one direction. */
export type NoMessages = Readonly<Record<never, never>>;

/** The fields of each message every frame posts to its editor, by the message's name. */
export interface SaidByTheFrame {
    /** The page has started and hears the editor from now on. */
    ready: NoFields;
    /** What became of the kept draft under this token. */
    drawn: { readonly token: string; readonly outcome: DrawnOutcome };
    /** A person clicked this part of the page. */
    partClicked: { readonly partId: string };
    /** The page leaves these parts out for its visit; the list may be empty. */
    partsHidden: { readonly partIds: readonly string[] };
}

/** The fields of each message every editor posts to its frame, by the message's name. */
export interface SaidByTheEditor {
    /** Show the kept draft under this token. */
    show: { readonly token: string };
    /** Drop any draft still on its way or waiting to be drawn. */
    cancel: NoFields;
    /** Behave this way. */
    mode: { readonly mode: PreviewMode };
    /** Outline this part, under this label; null outlines none. */
    outline: { readonly partId: string | null; readonly label: string };
}

/** The names of a table of messages. */
type NameIn<Table> = keyof Table & string;

/** The fields of the messages of one direction, by the message's name. */
type FieldsByName<Table> = { readonly [K in keyof Table]: object };

/** The messages of a consumer, which take no name every preview has. */
type Own<Table, Base> = FieldsByName<Table> & { readonly [K in keyof Base]?: never };

type Named<Name extends string, Fields> = { readonly channel: string; readonly type: Name } & Fields;
type MessagesByName<Table> = { readonly [K in NameIn<Table>]: Named<K, Table[K]> };

/** A message of a table; one name, or any of them. */
export type Message<Table, K extends NameIn<Table> = NameIn<Table>> = MessagesByName<Table>[K];

/** How the fields of each message are read, by its name; null for fields that are not the message's. */
export type Readers<Table> = { readonly [K in NameIn<Table>]: (fields: PostedFields) => Table[K] | null };

/** What is done with each message, by its name. */
export type Handlers<Table> = { readonly [K in NameIn<Table>]: (message: Message<Table, K>) => void };

/** What one side reads and hears: the messages of every preview and those of the consumer. */
interface Hearing<Base, Added> {
    /** The message that was posted; null for anything the other side does not say on this channel. */
    read(posted: unknown): Message<Base> | Message<Added> | null;
    /** Gives each message that was posted to the handler of its name, and nothing else to any. */
    hearing(handlers: Handlers<Base> & Handlers<Added>): (posted: unknown) => void;
}

/** The frame's side: what it says to the editor, and how it reads the editor. */
export interface FrameSide<Said, Told> extends Hearing<SaidByTheEditor, Told> {
    ready(): Message<SaidByTheFrame, 'ready'>;
    drawn(token: string, outcome: DrawnOutcome): Message<SaidByTheFrame, 'drawn'>;
    partClicked(partId: string): Message<SaidByTheFrame, 'partClicked'>;
    partsHidden(partIds: readonly string[]): Message<SaidByTheFrame, 'partsHidden'>;
    /** A message the consumer added. */
    own<K extends NameIn<Said>>(name: K, fields: Said[K]): Message<Said, K>;
}

/** The editor's side: what it says to the frame, and how it reads the frame. */
export interface EditorSide<Said, Told> extends Hearing<SaidByTheFrame, Said> {
    show(token: string): Message<SaidByTheEditor, 'show'>;
    cancel(): Message<SaidByTheEditor, 'cancel'>;
    mode(mode: PreviewMode): Message<SaidByTheEditor, 'mode'>;
    outline(partId: string | null, label: string): Message<SaidByTheEditor, 'outline'>;
    /** A message the consumer added. */
    own<K extends NameIn<Told>>(name: K, fields: Told[K]): Message<Told, K>;
}

export interface PreviewProtocol<Said, Told> {
    readonly frame: FrameSide<Said, Told>;
    readonly editor: EditorSide<Said, Told>;
}

const isRecord = (value: unknown): value is PostedFields =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/** An identifier: a text that is not empty; null for anything else. */
export const identifier = (value: unknown): string | null =>
    (typeof value === 'string' && value !== '' ? value : null);

/** One of the values of a closed list; null for anything else. */
export const oneOf = <T extends string>(allowed: readonly T[], value: unknown): T | null =>
    allowed.find((one) => one === value) ?? null;

/** A list whose every item the given reader reads; null for anything else. */
export function listOf<T>(value: unknown, readOne: (item: unknown) => T | null): readonly T[] | null {
    if (!Array.isArray(value)) {
        return null;
    }
    const listed: readonly unknown[] = value;
    const read: T[] = [];
    for (const item of listed) {
        const one = readOne(item);
        if (one === null) {
            return null;
        }
        read.push(one);
    }

    return read;
}

const OUTCOMES: readonly DrawnOutcome[] = ['shown', 'expired', 'refused'];
const MODES: readonly PreviewMode[] = ['edit', 'try'];

const saidByTheFrame: Readers<SaidByTheFrame> = {
    ready: () => ({}),
    drawn: (fields) => {
        const token = identifier(fields['token']);
        const outcome = oneOf(OUTCOMES, fields['outcome']);

        return token === null || outcome === null ? null : { token, outcome };
    },
    partClicked: (fields) => {
        const partId = identifier(fields['partId']);

        return partId === null ? null : { partId };
    },
    partsHidden: (fields) => {
        const partIds = listOf(fields['partIds'], identifier);

        return partIds === null ? null : { partIds };
    },
};

const saidByTheEditor: Readers<SaidByTheEditor> = {
    show: (fields) => {
        const token = identifier(fields['token']);

        return token === null ? null : { token };
    },
    cancel: () => ({}),
    mode: (fields) => {
        const mode = oneOf(MODES, fields['mode']);

        return mode === null ? null : { mode };
    },
    outline: (fields) => {
        const partId = identifier(fields['partId']);
        const label = fields['label'];

        return (partId === null && fields['partId'] !== null) || typeof label !== 'string' ? null : { partId, label };
    },
};

/** The messages of one table on one channel: building them, reading them, and giving them to their handlers. */
interface Channelled<Table> {
    build<K extends NameIn<Table>>(name: K, fields: Table[K]): Message<Table, K>;
    read(posted: unknown): Message<Table> | null;
    /** Whether the message was one of this table. */
    give(posted: unknown, handlers: Handlers<Table>): boolean;
}

function channelled<Table extends FieldsByName<Table>>(channel: string, readers: Readers<Table>): Channelled<Table> {
    const build = <K extends NameIn<Table>>(name: K, fields: Table[K]): Message<Table, K> =>
        ({ channel, type: name, ...fields });
    const isName = (name: unknown): name is NameIn<Table> =>
        typeof name === 'string' && Object.hasOwn(readers, name);

    /** Reads a message and hands it on together with its name, which ties the two for the compiler. */
    function reading<R>(posted: unknown, found: <K extends NameIn<Table>>(name: K, message: Message<Table, K>) => R): R | null {
        if (!isRecord(posted) || posted['channel'] !== channel) {
            return null;
        }
        const name = posted['type'];
        if (!isName(name)) {
            return null;
        }
        const fields = readers[name](posted);

        return fields === null ? null : found(name, build(name, fields));
    }

    return {
        build,
        read: (posted) => reading<Message<Table>>(posted, (_name, message) => message),
        give: (posted, handlers) => reading(posted, (name, message) => {
            handlers[name](message);

            return true;
        }) ?? false,
    };
}

function hearing<Base, Added>(base: Channelled<Base>, added: Channelled<Added>): Hearing<Base, Added> {
    return {
        read: (posted) => base.read(posted) ?? added.read(posted),
        hearing: (handlers) => (posted) => {
            if (!base.give(posted, handlers)) {
                added.give(posted, handlers);
            }
        },
    };
}

/**
 * The protocol of one consumer's preview.
 *
 * @param channel A name of the consumer's own, which tells its messages from anything else posted to a window
 * @param own The readers of the messages the consumer adds, by direction; an empty table where it adds none
 */
export function previewProtocol<Said extends Own<Said, SaidByTheFrame>, Told extends Own<Told, SaidByTheEditor>>(
    channel: string,
    own: { readonly fromTheFrame: Readers<Said>; readonly toTheFrame: Readers<Told> },
): PreviewProtocol<Said, Told> {
    const said = channelled<SaidByTheFrame>(channel, saidByTheFrame);
    const told = channelled<SaidByTheEditor>(channel, saidByTheEditor);
    const ownSaid = channelled<Said>(channel, own.fromTheFrame);
    const ownTold = channelled<Told>(channel, own.toTheFrame);

    return {
        frame: {
            ...hearing(told, ownTold),
            ready: () => said.build('ready', {}),
            drawn: (token, outcome) => said.build('drawn', { token, outcome }),
            partClicked: (partId) => said.build('partClicked', { partId }),
            partsHidden: (partIds) => said.build('partsHidden', { partIds: [...partIds] }),
            own: ownSaid.build,
        },
        editor: {
            ...hearing(said, ownSaid),
            show: (token) => told.build('show', { token }),
            cancel: () => told.build('cancel', {}),
            mode: (mode) => told.build('mode', { mode }),
            outline: (partId, label) => told.build('outline', { partId, label }),
            own: ownTold.build,
        },
    };
}
