import bcrypt from 'bcryptjs';

const daysFromNow = (days) => {
  const d = new Date(Date.now() + days * 24 * 60 * 60 * 1000);
  return d.toISOString();
};

export const store = {
  admins: [
    {
      id: 1,
      username: 'admin',
      email: 'admin@example.com',
      passwordHash: bcrypt.hashSync('1234', 10),
      ppic: 'admin_1756818621.jpg',
      createdAt: new Date().toISOString(),
    },
  ],
  users: [
    {
      id: 1,
      fullname: 'Demo Bidder',
      email: 'user@example.com',
      phone: '+1 555-0100',
      username: 'demobidder',
      passwordHash: bcrypt.hashSync('user123', 10),
      createdAt: new Date().toISOString(),
    },
  ],
  categories: [
    { id: 1, name: 'Electronics', createdAt: new Date().toISOString() },
    { id: 2, name: 'Vehicles', createdAt: new Date().toISOString() },
    { id: 3, name: 'Furniture', createdAt: new Date().toISOString() },
    { id: 4, name: 'Real Estate', createdAt: new Date().toISOString() },
    { id: 5, name: 'Art', createdAt: new Date().toISOString() },
  ],
  products: [
    {
      id: 1,
      product: 'iPhone 14 Pro',
      description: 'Latest iPhone model with 256GB storage',
      price: 999.0,
      deadline: daysFromNow(5),
      category_id: 1,
      image: 'prod_68b2b01691a863.68063407.jpg',
      createdAt: new Date().toISOString(),
    },
    {
      id: 2,
      product: 'Toyota Corolla 2021',
      description: 'Used car in great condition',
      price: 12000.0,
      deadline: daysFromNow(7),
      category_id: 2,
      image: 'prod_68b38345cb6030.20103640.jpg',
      createdAt: new Date().toISOString(),
    },
    {
      id: 3,
      product: 'Vintage Accent Chair',
      description: 'Mid-century modern wooden armchair in mint condition',
      price: 350.0,
      deadline: daysFromNow(10),
      category_id: 3,
      image: 'prod_68b6f9e6b1af72.38649819.jpg',
      createdAt: new Date().toISOString(),
    },
  ],
  bids: [
    {
      id: 1,
      product_id: 3,
      product_name: 'Vintage Accent Chair',
      current_price: 350.0,
      bid_price: 420.0,
      fullname: 'Demo Bidder',
      email: 'user@example.com',
      phone: '+1 555-0100',
      created_at: new Date().toISOString(),
    },
  ],
  nextIds: {
    admin: 2,
    user: 2,
    category: 6,
    product: 4,
    bid: 2,
  },
};

export function getHighestBidForProduct(productId) {
  const productBids = store.bids.filter((b) => b.product_id === productId);
  if (productBids.length === 0) return null;
  return productBids.reduce((max, b) => (b.bid_price > max.bid_price ? b : max), productBids[0]);
}

export function getCategoryName(categoryId) {
  const cat = store.categories.find((c) => c.id === categoryId);
  return cat ? cat.name : 'Uncategorized';
}
