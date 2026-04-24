<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

$title = 'Home';
$products = fetch_all(
    $conn,
    'SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.is_visible = 1 ORDER BY p.created_at DESC LIMIT 4'
);

include __DIR__ . '/includes/header.php';
?>

<section class="relative min-h-[707px] flex items-center overflow-hidden">
    <div class="absolute inset-0 z-0">
        <img class="w-full h-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBMDNbV2KzB1cCYq5E7FRp40BSuZYFQ7qJanV3HIGwqqzdWkkGIOyZaA3u0X5omGacdRATnKOL02CLmFaMDV672VnSVLh9q9NTToavPT-wkDCcdLAQBlZvpHRqZISmCN3YmifDXIHhcV8m-kTMO1RXKBZT3oTrU5UVyU4Mpe4njHdsgQUsdWU4Ewgsl3K-gxF432kd0sjfP3ZbskeZ5bsXLVlDeoxWE0Kke-nbmE-vUIB_J7Qrvr3g-FCFBLo2JgJfwbeeQAp1WmxE" alt="Steel warehouse"/>
        <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-900/80 to-transparent"></div>
    </div>
    <div class="relative z-10 max-w-7xl mx-auto px-6 w-full py-20">
        <div class="max-w-2xl">
            <span class="text-on-primary-container bg-primary-container/20 border border-primary-container/30 px-3 py-1 text-xs font-semibold rounded-full mb-6 inline-block">ISO 9001:2015 Certified</span>
            <h1 class="font-['Work_Sans'] text-5xl leading-tight text-white mb-6 uppercase tracking-tight">Premium Stainless <br/><span class="text-primary-fixed">Steel Solutions</span></h1>
            <p class="text-lg text-slate-300 mb-20 max-w-lg">Engineered for durability, precision-crafted for performance. We supply high-grade steel components for industrial giants worldwide.</p>
            <div class="flex flex-wrap gap-4">
                <a class="bg-primary-container text-on-primary px-8 py-4 font-semibold rounded-lg metallic-shine border-t border-white/20 hover:scale-[0.98] transition-transform flex items-center gap-2" href="/GiriRajSteel/products.php">
                    View Stocks
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
                <a class="bg-transparent border border-white/30 text-white px-8 py-4 font-semibold rounded-lg hover:bg-white/10 transition-colors" href="/GiriRajSteel/contact.php">Send Inquiry</a>
            </div>
        </div>
    </div>
</section>

<section class="bg-primary-container py-6 relative -mt-12 mx-6 max-w-5xl md:mx-auto z-20 rounded-xl atmospheric-softness">
    <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-800">
        <div class="px-8 py-6 text-center">
            <div class="font-['Work_Sans'] text-3xl text-white">500+</div>
            <div class="text-xs tracking-wider text-on-primary-container">Premium Products</div>
        </div>
        <div class="px-8 py-6 text-center">
            <div class="font-['Work_Sans'] text-3xl text-white">1200+</div>
            <div class="text-xs tracking-wider text-on-primary-container">Global Clients</div>
        </div>
        <div class="px-8 py-6 text-center">
            <div class="font-['Work_Sans'] text-3xl text-white">25k+</div>
            <div class="text-xs tracking-wider text-on-primary-container">Orders Fulfilled</div>
        </div>
    </div>
</section>

<section class="py-20 max-w-7xl mx-auto px-6">
    <div class="flex items-end justify-between mb-12">
        <div>
            <h2 class="font-['Work_Sans'] text-3xl text-slate-900 mb-2">Inventory Categories</h2>
            <p class="text-slate-500">Browse our extensive range of industrial grade materials.</p>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="group relative h-80 overflow-hidden rounded-xl bg-slate-900 cursor-pointer">
            <img class="w-full h-full object-cover opacity-60 group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuAxptjx6pfUUcSGh8N-IfBydB_Unfvc2M9-jMeGmJugjB7KU9Nq6XMyrs_ElUTKNsgYqUPamnssHg9pzp091tMi018IFwmC6Q2rjtJDqxKJamwIcxZjRsHWvnve6Pw2ytPSMuXlJmGChkFU0zbf4gWLYzXABCSnAZ53JAAxqeSps75ioJefFKgnCcK2BHRgqxZ4eSwOd9YiucQ0W55bVFLjETk3GIHArdgfBlr3H-gOWMEZkaVYAc5Qq6A77N6XNtbopb9K27v__O0" alt="Steel sheets"/>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 to-transparent"></div>
            <div class="absolute bottom-0 left-0 p-8">
                <h3 class="font-['Work_Sans'] text-2xl text-white mb-2">Steel Sheets</h3>
                <p class="text-slate-300 text-sm mb-4">Corrosion resistant, available in multiple finishes.</p>
                <a class="text-xs tracking-wider text-primary-fixed border-b border-primary-fixed pb-1" href="/GiriRajSteel/products.php">Explore Inventory</a>
            </div>
        </div>
        <div class="group relative h-80 overflow-hidden rounded-xl bg-slate-900 cursor-pointer">
            <img class="w-full h-full object-cover opacity-60 group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDmQ1mR15xjIm6B3koodau1-HgAoQawd9BaZXFrBF7txrRU4tQX5HHGXKi_7lhDEFAeyyETm-jd81LCf87tMy1KAtH-wgCI_4dg8XV6hWv65ulJcZbcMFUmOCNLkMsjGEcQqRq69VqxeTtoL25P4DpaCQIImfihVv567K1gbqP6H41XWTLUIDkcRx8-kaZgnnlY0Edo38SRdxx_yAI45B9QoZFbH9fZztF-dgjJFbZSLnfQi2QV3-zkEyCRVMuZuJanH1laW1B3_1g" alt="Steel pipes"/>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 to-transparent"></div>
            <div class="absolute bottom-0 left-0 p-8">
                <h3 class="font-['Work_Sans'] text-2xl text-white mb-2">Steel Pipes &amp; Tubes</h3>
                <p class="text-slate-300 text-sm mb-4">High-pressure structural components for engineering.</p>
                <a class="text-xs tracking-wider text-primary-fixed border-b border-primary-fixed pb-1" href="/GiriRajSteel/products.php">Explore Inventory</a>
            </div>
        </div>
    </div>
</section>

<section class="bg-surface-container-low py-20">
    <div class="max-w-7xl mx-auto px-6">
        <div class="mb-12">
            <span class="text-xs text-on-secondary-container bg-secondary-container px-3 py-1 rounded-full">New Arrivals</span>
            <h2 class="font-['Work_Sans'] text-3xl text-slate-900 mt-4">Featured Materials</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($products as $product): ?>
                <div class="bg-white rounded-lg border border-slate-200 overflow-hidden hover:shadow-lg transition-all group">
                    <div class="h-48 overflow-hidden bg-slate-100">
                        <img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="<?= e($product['photo_url'] ?: 'https://images.unsplash.com/photo-1597423279794-86f8455e7f44?q=80&w=1200&auto=format&fit=crop') ?>" alt="<?= e((string) $product['title']) ?>"/>
                    </div>
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h4 class="font-['Work_Sans'] text-base text-slate-900"><?= e((string) $product['title']) ?></h4>
                                <p class="text-slate-500 text-sm">Grade <?= e((string) $product['grade']) ?></p>
                            </div>
                            <?php if ((int) $product['stock_quantity'] > 0): ?>
                                <span class="bg-green-100 text-green-700 text-xs font-semibold px-2 py-1 rounded">In Stock</span>
                            <?php else: ?>
                                <span class="bg-amber-100 text-amber-700 text-xs font-semibold px-2 py-1 rounded">Limited</span>
                            <?php endif; ?>
                        </div>
                        <div class="space-y-1 mb-6">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Type:</span>
                                <span class="font-semibold"><?= e((string) $product['type']) ?></span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Stock:</span>
                                <span class="font-semibold"><?= (int) $product['stock_quantity'] ?></span>
                            </div>
                        </div>
                        <a class="block text-center border border-primary-container text-primary-container py-2 text-xs font-semibold tracking-wide hover:bg-primary-container hover:text-white transition-colors rounded" href="/GiriRajSteel/product_details.php?id=<?= (int) $product['id'] ?>">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-20 max-w-7xl mx-auto px-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
        <div>
            <h2 class="font-['Work_Sans'] text-5xl text-slate-900 mb-12">Precision &amp; Strength <br/>Since 1998</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="space-y-3">
                    <span class="material-symbols-outlined text-primary-container" style="font-size: 40px;">verified</span>
                    <h4 class="font-['Work_Sans'] text-base font-bold">High Quality</h4>
                    <p class="text-slate-500 text-sm">Every batch undergoes rigorous 5-point quality checks to ensure material integrity.</p>
                </div>
                <div class="space-y-3">
                    <span class="material-symbols-outlined text-primary-container" style="font-size: 40px;">inventory</span>
                    <h4 class="font-['Work_Sans'] text-base font-bold">Reliable Inventory</h4>
                    <p class="text-slate-500 text-sm">Massive stock-holding capacity ensures your projects never face downtime.</p>
                </div>
                <div class="space-y-3">
                    <span class="material-symbols-outlined text-primary-container" style="font-size: 40px;">bolt</span>
                    <h4 class="font-['Work_Sans'] text-base font-bold">Fast Inquiry</h4>
                    <p class="text-slate-500 text-sm">Get quotes within 2 hours of inquiry submission with technical support.</p>
                </div>
                <div class="space-y-3">
                    <span class="material-symbols-outlined text-primary-container" style="font-size: 40px;">handshake</span>
                    <h4 class="font-['Work_Sans'] text-base font-bold">Trusted Supplier</h4>
                    <p class="text-slate-500 text-sm">Serving the pharmaceutical, oil, and construction industries for over 25 years.</p>
                </div>
            </div>
        </div>
        <div class="relative">
            <div class="aspect-square bg-slate-100 rounded-2xl overflow-hidden atmospheric-softness border border-slate-200">
                <img class="w-full h-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBGwXHKNKIk7OJ_c9VY5EeokzaiQWmPPE2etZUBtqszSvKnx-0rJsqmjmDxw383fkm--zYUJhCHNmcKzC1QS3P2CxbqCDCU-U9g0w5t-Lp6nDMnqZqF822u3j3YRDperR_FEvitl0xnYpqL83Kc8cL80lj0NutK_IJrK8gflTsQODYzwnlXRhML_tOO8dXW2eomuJsDpZDZlnj4zyEGdbYK7oe_7aNiXvJzyoCxZJYFZ9kwDGRA8VjAYmKW-_4-JWnuYiKKp_iJ5kg" alt="Worker inspecting steel"/>
            </div>
            <div class="absolute -bottom-6 -left-6 bg-white p-8 rounded-xl shadow-xl border border-slate-100 max-w-xs">
                <p class="italic text-slate-600 text-sm">"GiriRaj Steel has been our go-to partner for all structural requirements. Their turnaround time is unmatched."</p>
                <p class="font-bold text-slate-900 mt-4 text-sm">- Lead Engineer, L&amp;T Infrastructure</p>
            </div>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 mb-20">
    <div class="bg-primary-container rounded-2xl p-20 text-center relative overflow-hidden">
        <div class="absolute inset-0 opacity-10 pointer-events-none">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-white to-transparent"></div>
        </div>
        <div class="relative z-10">
            <h2 class="font-['Work_Sans'] text-3xl text-white mb-6">Looking for custom steel requirements?</h2>
            <p class="text-slate-400 text-lg mb-12 max-w-2xl mx-auto">Our technical experts are ready to help you find the right material grade and dimensions for your specific industrial application.</p>
            <a class="inline-block bg-white text-slate-900 px-16 py-4 text-xs font-semibold tracking-wider rounded-lg hover:bg-slate-100 transition-all metallic-shine shadow-lg" href="/GiriRajSteel/contact.php">Send Inquiry Now</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
