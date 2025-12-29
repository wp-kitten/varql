<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VarQL - Simplified Data Fetching for Laravel & PHP</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet"/>
    <style>
        body {
            font-family: 'Figtree', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(-45deg, #667eea, #764ba2, #4facfe, #00f2fe);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }

        @keyframes gradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease-out;
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        .code-glow {
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.3);
        }
    </style>
</head>
<body class="antialiased bg-gray-50 text-gray-900 overflow-x-hidden">
<!-- Hero Section -->
<header class="gradient-bg text-white py-32 px-6">
    <div class="max-w-6xl mx-auto text-center reveal">
        <h1 class="text-6xl md:text-8xl font-bold mb-6 tracking-tight">VarQL</h1>
        <p class="text-xl md:text-3xl mb-12 opacity-90 max-w-3xl mx-auto leading-relaxed">
            The simplified data fetching system for Laravel.
            <span class="block mt-2 font-semibold">A developer-friendly alternative to GraphQL.</span>
        </p>
        <div class="flex flex-col sm:flex-row justify-center gap-6">
            <a href="#features"
               class="bg-white text-indigo-600 px-10 py-4 rounded-full font-bold text-lg hover:scale-105 transition-transform shadow-xl">
                Explore Features
            </a>
            <a href="#get-started"
               class="bg-transparent text-white px-10 py-4 rounded-full font-bold text-lg border-2 border-white hover:bg-white hover:text-indigo-600 transition-all">
                Quick Start
            </a>
        </div>
    </div>
</header>

<!-- Features Section -->
<section id="features" class="py-32 px-6">
    <div class="max-w-6xl mx-auto">
        <h2 class="text-4xl md:text-5xl font-bold text-center mb-20 reveal">Why choose VarQL?</h2>
        <div class="grid md:grid-cols-3 gap-12">
            <div
                class="bg-white p-10 rounded-3xl shadow-sm hover:shadow-2xl transition-all hover:-translate-y-2 reveal">
                <div
                    class="w-16 h-16 bg-indigo-100 text-indigo-600 flex items-center justify-center rounded-2xl mb-8 text-3xl font-bold">
                    1
                </div>
                <h3 class="text-2xl font-bold mb-4">Zero-Config Schema</h3>
                <p class="text-gray-600 leading-relaxed text-lg">Automatically discovers your database structure. No
                    manual Type or Resolver
                    definitions needed. If you add a column, it's instantly available.</p>
            </div>
            <div class="bg-white p-10 rounded-3xl shadow-sm hover:shadow-2xl transition-all hover:-translate-y-2 reveal"
                 style="transition-delay: 100ms">
                <div
                    class="w-16 h-16 bg-indigo-100 text-indigo-600 flex items-center justify-center rounded-2xl mb-8 text-3xl font-bold">
                    2
                </div>
                <h3 class="text-2xl font-bold mb-4">Eloquent-Native</h3>
                <p class="text-gray-600 leading-relaxed text-lg">Built specifically for Eloquent. Supports dot-notation
                    for relationships and
                    automatically optimizes SQL to select only requested fields.</p>
            </div>
            <div class="bg-white p-10 rounded-3xl shadow-sm hover:shadow-2xl transition-all hover:-translate-y-2 reveal"
                 style="transition-delay: 200ms">
                <div
                    class="w-16 h-16 bg-indigo-100 text-indigo-600 flex items-center justify-center rounded-2xl mb-8 text-3xl font-bold">
                    3
                </div>
                <h3 class="text-2xl font-bold mb-4">Low Overhead</h3>
                <p class="text-gray-600 leading-relaxed text-lg">A single core class that avoids the weight of a full
                    GraphQL engine. No new
                    query language to learn—just standard HTTP parameters.</p>
            </div>
        </div>
    </div>
</section>

<!-- Comparison Section -->
<section class="bg-gray-900 py-32 px-6 text-white">
    <div class="max-w-4xl mx-auto reveal">
        <h2 class="text-4xl md:text-5xl font-bold text-center mb-16">VarQL vs GraphQL</h2>
        <div class="overflow-hidden rounded-3xl shadow-2xl border border-gray-800">
            <table class="w-full text-left border-collapse">
                <thead>
                <tr class="bg-indigo-600 text-white">
                    <th class="p-6 text-xl">Feature</th>
                    <th class="p-6 text-xl text-gray-300">GraphQL</th>
                    <th class="p-6 text-xl">VarQL</th>
                </tr>
                </thead>
                <tbody class="bg-gray-800/50">
                <tr class="border-b border-gray-700">
                    <td class="p-6 font-semibold">Setup</td>
                    <td class="p-6 text-gray-400">High (Schemas, Types)</td>
                    <td class="p-6 text-indigo-400 font-bold">Low (Auto-discovery)</td>
                </tr>
                <tr class="border-b border-gray-700">
                    <td class="p-6 font-semibold">Learning Curve</td>
                    <td class="p-6 text-gray-400">Steep (New Syntax)</td>
                    <td class="p-6 text-indigo-400 font-bold">Shallow (HTTP Params)</td>
                </tr>
                <tr class="border-b border-gray-700">
                    <td class="p-6 font-semibold">Performance</td>
                    <td class="p-6 text-gray-400">Risk of N+1</td>
                    <td class="p-6 text-indigo-400 font-bold">Direct SQL Optimization</td>
                </tr>
                <tr>
                    <td class="p-6 font-semibold">Development</td>
                    <td class="p-6 text-gray-400">Slower (Constant Updates)</td>
                    <td class="p-6 text-indigo-400 font-bold">Faster (Instant Access)</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Code Examples -->
<section id="get-started" class="py-32 px-6 bg-white">
    <div class="max-w-4xl mx-auto">
        <h2 class="text-4xl md:text-5xl font-bold text-center mb-20 reveal">Get Started in Seconds</h2>

        <div class="mb-16 reveal">
            <h3 class="text-2xl font-bold mb-6 flex items-center">
                <span class="mr-3 text-3xl">🚀</span> 1. Simple Fetch
            </h3>
            <div class="bg-gray-900 text-gray-100 p-8 rounded-2xl overflow-x-auto code-glow group">
                <code class="text-indigo-400">GET</code> <code class="group-hover:text-white transition-colors">/varql?model=user&fields=name,email&id=1</code>
            </div>
        </div>

        <div class="mb-16 reveal">
            <h3 class="text-2xl font-bold mb-6 flex items-center">
                <span class="mr-3 text-3xl">🔗</span> 2. Nested Relationships
            </h3>
            <div class="bg-gray-900 text-gray-100 p-8 rounded-2xl overflow-x-auto code-glow group">
                <code class="text-indigo-400">GET</code> <code class="group-hover:text-white transition-colors">/varql?model=user&fields=name,posts.title&id=1</code>
            </div>
        </div>

        <div class="reveal">
            <h3 class="text-2xl font-bold mb-6 flex items-center">
                <span class="mr-3 text-3xl">⚙️</span> 3. Advanced Filtering
            </h3>
            <div class="bg-gray-900 text-gray-100 p-8 rounded-2xl overflow-x-auto code-glow group">
                <code class="text-indigo-400">GET</code>
                <code class="group-hover:text-white transition-colors">/varql?model=user&fields=name&filters[email][like]=john%</code>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="gradient-bg text-white py-32 px-6 text-center">
    <div class="reveal">
        <h2 class="text-4xl md:text-6xl font-bold mb-8">Ready to simplify your API?</h2>
        <p class="text-xl md:text-2xl mb-12 opacity-90">Open source and free to use in any Eloquent-powered project.</p>
        <a href="https://github.com/wp-kitten/varql"
           class="bg-white text-indigo-600 px-12 py-5 rounded-full font-bold text-2xl hover:shadow-2xl transition-all hover:scale-105 inline-block">
            View on GitHub
        </a>
    </div>
</section>

<footer class="py-12 text-center text-gray-500 bg-gray-50 border-t">
    <p class="text-lg">&copy; <?php echo date('Y'); ?> VarQL. Licensed under MIT.</p>
</footer>

<script>
    const observerOptions = {
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
            }
        });
    }, observerOptions);

    document.querySelectorAll('.reveal').forEach((el) => {
        observer.observe(el);
    });
</script>
</body>
</html>
