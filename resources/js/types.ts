export type Article = {
  id: number;
  title: string;
  category: number;
  content: string;
  created_at: string | null;
  updated_at: string | null;
};

export type ArticleSummary = Omit<Article, 'content'>;

export type Category = {
  categoryId: number;
  categoryName: string;
};

export type Auth = {
  user: {
    id: number;
    name: string;
    email: string;
  };
};
