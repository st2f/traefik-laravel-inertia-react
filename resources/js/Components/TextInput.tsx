import { forwardRef, type InputHTMLAttributes, useEffect, useImperativeHandle, useRef } from 'react';

type TextInputProps = InputHTMLAttributes<HTMLInputElement> & {
  isFocused?: boolean;
};

export default forwardRef<HTMLInputElement, TextInputProps>(function TextInput(
  { type = 'text', className = '', isFocused = false, ...props },
  ref,
) {
  const input = useRef<HTMLInputElement>(null);

  useImperativeHandle(ref, () => input.current);

  useEffect(() => {
    if (isFocused) {
      input.current?.focus();
    }
  }, [isFocused]);

  return (
    <input
      {...props}
      type={type}
      className={
        'border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm ' +
        className
      }
      ref={input}
    />
  );
});
