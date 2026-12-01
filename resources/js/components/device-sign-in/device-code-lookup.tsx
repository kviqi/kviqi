import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { show } from '@/routes/device';

type DeviceCodeLookupProps = {
    code: string;
};

export function DeviceCodeLookup({ code }: DeviceCodeLookupProps) {
    return (
        <Form {...show.form()} className="flex flex-col gap-4">
            {({ processing }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="code">Code from the app</Label>
                        <Input
                            id="code"
                            name="code"
                            required
                            autoFocus
                            autoComplete="off"
                            autoCapitalize="characters"
                            spellCheck={false}
                            defaultValue={code.toUpperCase()}
                            placeholder="ABCD1234"
                            className="font-mono tracking-widest uppercase"
                        />
                    </div>
                    <Button
                        type="submit"
                        className="w-full"
                        disabled={processing}
                    >
                        {processing && <Spinner />}
                        Continue
                    </Button>
                </>
            )}
        </Form>
    );
}
