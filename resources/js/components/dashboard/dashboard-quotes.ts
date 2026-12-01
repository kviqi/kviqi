interface IQuote {
    text: string;
    author: string;
}

const UPLIFTING_QUOTES: IQuote[] = [
    {
        text: 'The best way to get started is to quit talking and begin doing.',
        author: 'Walt Disney',
    },
    {
        text: 'It always seems impossible until it’s done.',
        author: 'Nelson Mandela',
    },
    {
        text: 'What you get by achieving your goals is not as important as what you become by achieving your goals.',
        author: 'Zig Ziglar',
    },
    {
        text: 'Believe you can and you’re halfway there.',
        author: 'Theodore Roosevelt',
    },
    {
        text: 'Keep your face always toward the sunshine—and shadows will fall behind you.',
        author: 'Walt Whitman',
    },
    {
        text: 'The only way to do great work is to love what you do.',
        author: 'Steve Jobs',
    },
    {
        text: 'You are never too old to set another goal or to dream a new dream.',
        author: 'C. S. Lewis',
    },
    {
        text: 'Start where you are. Use what you have. Do what you can.',
        author: 'Arthur Ashe',
    },
    {
        text: 'Happiness is not something ready-made. It comes from your own actions.',
        author: 'Dalai Lama',
    },
    {
        text: 'Act as if what you do makes a difference. It does.',
        author: 'William James',
    },
    {
        text: 'Do what you can, with what you have, where you are.',
        author: 'Theodore Roosevelt',
    },
    {
        text: 'The future belongs to those who believe in the beauty of their dreams.',
        author: 'Eleanor Roosevelt',
    },
    {
        text: 'Success is not final, failure is not fatal: it is the courage to continue that counts.',
        author: 'Winston Churchill',
    },
    {
        text: 'In the middle of every difficulty lies opportunity.',
        author: 'Albert Einstein',
    },
    {
        text: 'Be yourself; everyone else is already taken.',
        author: 'Oscar Wilde',
    },
    {
        text: 'The secret of getting ahead is getting started.',
        author: 'Mark Twain',
    },
    {
        text: 'If you want to lift yourself up, lift up someone else.',
        author: 'Booker T. Washington',
    },
    {
        text: 'A journey of a thousand miles begins with a single step.',
        author: 'Lao Tzu',
    },
    {
        text: 'What we think, we become.',
        author: 'Buddha',
    },
    {
        text: 'Nothing is impossible. The word itself says “I’m possible!”',
        author: 'Audrey Hepburn',
    },
    {
        text: 'You miss 100% of the shots you don’t take.',
        author: 'Wayne Gretzky',
    },
    {
        text: 'Optimism is the faith that leads to achievement.',
        author: 'Helen Keller',
    },
    {
        text: 'The only limit to our realization of tomorrow is our doubts of today.',
        author: 'Franklin D. Roosevelt',
    },
    {
        text: 'Try to be a rainbow in someone else’s cloud.',
        author: 'Maya Angelou',
    },
    {
        text: 'Done is better than perfect.',
        author: 'Sheryl Sandberg',
    },
    {
        text: 'Wherever you go, go with all your heart.',
        author: 'Confucius',
    },
    {
        text: 'Small steps every day add up to big results.',
        author: 'Anonymous',
    },
    {
        text: 'Your limitation—it’s only your imagination.',
        author: 'Anonymous',
    },
    {
        text: 'Make each day your masterpiece.',
        author: 'John Wooden',
    },
    {
        text: 'Courage doesn’t always roar. Sometimes courage is the quiet voice at the end of the day saying, “I will try again tomorrow.”',
        author: 'Mary Anne Radmacher',
    },
];

function dayOfYear(date: Date): number {
    const start = new Date(date.getFullYear(), 0, 0);
    const diff = date.getTime() - start.getTime();
    const oneDay = 1000 * 60 * 60 * 24;

    return Math.floor(diff / oneDay);
}

/** The same quote all day, a new one each day. */
export function quoteForToday(): IQuote {
    const index = dayOfYear(new Date()) % UPLIFTING_QUOTES.length;

    return UPLIFTING_QUOTES[index] ?? UPLIFTING_QUOTES[0];
}
