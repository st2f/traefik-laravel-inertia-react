import ArticleForm from '@/Components/ArticleForm';
import { mockArticle, mockRawCategories } from '@/__mocks__/testData';
import { router } from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import { vi } from 'vitest';

describe('ArticleForm', () => {
  const post = vi.spyOn(router, 'post').mockImplementation(() => {});
  const patch = vi.spyOn(router, 'patch').mockImplementation(() => {});

  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('posts a new article', () => {
    render(<ArticleForm categories={mockRawCategories} />);

    fireEvent.change(screen.getByLabelText('Title'), { target: { value: 'New title' } });
    fireEvent.change(screen.getByLabelText('Category'), { target: { value: '2' } });
    fireEvent.change(document.querySelector('#content'), { target: { value: 'New content' } });
    fireEvent.click(screen.getByRole('button', { name: 'Save' }));

    expect(post).toHaveBeenCalledWith(
      route('article.create'),
      { title: 'New title', category: '2', content: 'New content' },
      expect.anything(),
    );
    expect(patch).not.toHaveBeenCalled();
  });

  it('starts from the article and patches the changes', () => {
    render(<ArticleForm article={mockArticle} categories={mockRawCategories} />);

    expect(screen.getByLabelText('Title')).toHaveValue(mockArticle.title);
    expect(screen.getByLabelText('Category')).toHaveDisplayValue('Science');
    expect(document.querySelector('#content')).toHaveValue(mockArticle.content);

    fireEvent.change(screen.getByLabelText('Title'), { target: { value: 'Changed' } });
    fireEvent.click(screen.getByRole('button', { name: 'Save' }));

    expect(patch).toHaveBeenCalledWith(
      route('article.update', { id: mockArticle.id }),
      { title: 'Changed', category: '2', content: mockArticle.content },
      expect.anything(),
    );
    expect(post).not.toHaveBeenCalled();
  });

  it('keeps unsaved content when switching to the preview and back', () => {
    render(<ArticleForm article={mockArticle} categories={mockRawCategories} />);

    fireEvent.change(document.querySelector('#content'), { target: { value: '## Draft heading' } });
    fireEvent.click(screen.getByRole('button', { name: 'Preview' }));
    expect(screen.getByRole('heading', { name: 'Draft heading' })).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Content' }));
    expect(document.querySelector('#content')).toHaveValue('## Draft heading');
    expect(patch).not.toHaveBeenCalled();
  });
});
