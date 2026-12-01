export interface IChannelNameProps {
    /** The name without its `#`. */
    name: string;
}

/** A channel's name after a muted `#`, which screen readers skip. */
export function ChannelName({ name }: IChannelNameProps) {
    return (
        <>
            <span aria-hidden className="mr-1 text-muted-foreground">
                #
            </span>
            {name}
        </>
    );
}
